#!/usr/bin/env python3
"""
Claim Denial Prediction Model Training Script

Trains an XGBoost classifier on historical claim data and persists:
- denial_predictor_v1.joblib
- feature_names_v1.json
- encoders_v1.joblib (deterministic gender/payer mappings and defaults)

Input: JSON via --stdin ({"claims": [...]} or raw list) or positional file path.
Output: Single JSON object on stdout.
"""

import argparse
import json
import math
import os
import sys
from datetime import datetime
from pathlib import Path

CANONICAL_GENDER_MAPPING = {
    "male": 0,
    "female": 1,
    "other": 2,
    "unknown": 3,
}

FEATURE_COLUMNS = [
    "patient_age",
    "patient_gender_encoded",
    "icd10_count",
    "cpt_count",
    "payer_encoded",
    "provider_id",
    "claim_amount",
    "claim_length",
]


def get_model_dir(override=None) -> Path:
    if override:
        return Path(override).resolve()
    env_dir = os.getenv("DENIAL_MODEL_DIR")
    if env_dir:
        return Path(env_dir).resolve()
    return Path(__file__).resolve().parent.parent / "models"


def calculate_age(birth_date_str):
    """Calculate age from birth date string (YYYY-MM-DD)."""
    if not birth_date_str:
        return None
    try:
        birth_date = datetime.strptime(str(birth_date_str)[:10], "%Y-%m-%d")
        today = datetime.now()
        return (
            today.year
            - birth_date.year
            - ((today.month, today.day) < (birth_date.month, birth_date.day))
        )
    except (ValueError, TypeError):
        return None


def calculate_claim_length(service_date_str, submission_date_str):
    """Calculate claim processing length in days."""
    if not service_date_str or not submission_date_str:
        return None
    try:
        service_date = datetime.strptime(str(service_date_str)[:10], "%Y-%m-%d")
        submission_date = datetime.strptime(str(submission_date_str)[:10], "%Y-%m-%d")
        return (submission_date - service_date).days
    except (ValueError, TypeError):
        return None


def normalize_token(value) -> str:
    if value is None:
        return "unknown"
    if isinstance(value, float) and (math.isnan(value) or math.isinf(value)):
        return "unknown"
    text = str(value).strip().lower()
    return text if text else "unknown"


def fit_encoders(df) -> dict:
    """Fit deterministic encoders and imputation defaults."""
    import pandas as pd

    ages = (
        pd.to_numeric(df["patient_age"], errors="coerce")
        if "patient_age" in df.columns
        else pd.Series(dtype=float)
    )
    default_age = (
        float(ages.median())
        if not ages.empty and ages.notna().any()
        else 35.0
    )

    lengths = df.apply(
        lambda row: calculate_claim_length(
            row.get("service_date"), row.get("submission_date")
        ),
        axis=1,
    )
    valid_lengths = lengths.dropna()
    default_claim_length = (
        float(valid_lengths.median()) if not valid_lengths.empty else 7.0
    )

    payer_values = (
        df["payer"].tolist() if "payer" in df.columns else []
    )
    payers = sorted(
        {
            normalize_token(v)
            for v in payer_values
            if normalize_token(v) != "unknown"
        }
    )
    payer_mapping = {"unknown": 0}
    for idx, payer in enumerate(payers, start=1):
        payer_mapping[payer] = idx

    return {
        "gender_mapping": dict(CANONICAL_GENDER_MAPPING),
        "payer_mapping": payer_mapping,
        "default_age": default_age,
        "default_claim_length": default_claim_length,
    }


def _encode_gender(raw_gender, mapping) -> int:
    key = normalize_token(raw_gender)
    if key not in mapping:
        key = "unknown"
    return int(mapping.get(key, mapping.get("unknown", 3)))


def _encode_payer(raw_payer, mapping) -> int:
    key = normalize_token(raw_payer)
    if key in mapping:
        return int(mapping[key])
    return int(mapping.get("unknown", 0))


def engineer_features(df, encoders: dict):
    """Create deterministic numeric features for training and inference parity."""
    import pandas as pd

    out = df.copy()

    column_defaults = {
        "patient_age": None,
        "patient_gender": None,
        "icd10_codes": None,
        "cpt_codes": None,
        "payer": None,
        "primary_doctor_id": 0,
        "expected_amount": 0,
        "service_date": None,
        "submission_date": None,
        "claim_status": "unknown",
    }
    for col, default in column_defaults.items():
        if col not in out.columns:
            out[col] = default

    out["patient_age"] = pd.to_numeric(
        out["patient_age"], errors="coerce"
    ).fillna(encoders["default_age"])

    out["patient_gender_encoded"] = [
        _encode_gender(v, encoders["gender_mapping"])
        for v in out["patient_gender"].tolist()
    ]

    out["icd10_count"] = [
        len(v) if isinstance(v, (list, tuple, set)) else 0
        for v in out["icd10_codes"].tolist()
    ]

    out["cpt_count"] = [
        len(v) if isinstance(v, (list, tuple, set)) else 0
        for v in out["cpt_codes"].tolist()
    ]

    out["payer_encoded"] = [
        _encode_payer(v, encoders["payer_mapping"])
        for v in out["payer"].tolist()
    ]

    out["provider_id"] = (
        pd.to_numeric(out["primary_doctor_id"], errors="coerce")
        .fillna(0)
        .astype(int)
    )

    out["claim_amount"] = pd.to_numeric(
        out["expected_amount"], errors="coerce"
    ).fillna(0.0)

    out["claim_length"] = out.apply(
        lambda row: calculate_claim_length(
            row.get("service_date"), row.get("submission_date")
        ),
        axis=1,
    )
    out["claim_length"] = out["claim_length"].fillna(encoders["default_claim_length"])

    return out


def prepare_training_data(df):
    """Prepare feature matrix and binary target (1 = denied, 0 = otherwise)."""
    status_series = (
        df["claim_status"]
        if "claim_status" in df.columns
        else df.index.to_series().map(lambda _: "unknown")
    )
    target = status_series.apply(
        lambda x: 1 if str(x).strip().lower() == "denied" else 0
    )

    X = df[FEATURE_COLUMNS].astype(float)
    return X, target.astype(int)


def load_input_data(args):
    try:
        import pandas as pd
    except ImportError as exc:
        raise RuntimeError(
            f"Required Python ML dependency is not installed: {exc.name}"
        ) from exc

    if getattr(args, "stdin", False):
        raw = sys.stdin.read()
        if not raw.strip():
            return pd.DataFrame()
        data = json.loads(raw)
    elif args.data_file:
        with open(args.data_file, "r", encoding="utf-8") as f:
            data = json.load(f)
    else:
        raise ValueError("No input provided (use --stdin or pass a JSON file)")

    if isinstance(data, dict) and isinstance(data.get("claims"), list):
        records = data["claims"]
    elif isinstance(data, list):
        records = data
    elif isinstance(data, dict):
        records = [data]
    else:
        raise ValueError("Training data must be a JSON list or object")

    return pd.DataFrame(records)


def _atomic_write_bytes(target: Path, writer_fn):
    target.parent.mkdir(parents=True, exist_ok=True)
    tmp_path = target.with_name(target.name + ".tmp")
    writer_fn(tmp_path)
    os.replace(str(tmp_path), str(target))


def train_and_save(df, model_dir_override=None) -> dict:
    if df.empty:
        raise ValueError("No training claims provided")

    try:
        import numpy as np
        from sklearn.metrics import classification_report, roc_auc_score
        from sklearn.model_selection import train_test_split
        from xgboost import XGBClassifier
        import joblib
    except ImportError as exc:
        raise RuntimeError(
            f"Required Python ML dependency is not installed: {exc.name}"
        ) from exc

    encoders = fit_encoders(df)
    engineered = engineer_features(df, encoders)
    X, y = prepare_training_data(engineered)

    total = len(X)
    denied_count = int(y.sum())
    approved_count = int(total - denied_count)

    if total >= 5 and denied_count >= 2 and approved_count >= 2:
        X_train, X_test, y_train, y_test = train_test_split(
            X, y, test_size=0.2, random_state=42, stratify=y
        )
    elif total >= 2:
        X_train, X_test, y_train, y_test = train_test_split(
            X, y, test_size=0.2, random_state=42
        )
    else:
        X_train, X_test, y_train, y_test = X, X, y, y

    pos_train = int((y_train == 1).sum())
    neg_train = int((y_train == 0).sum())
    scale_pos_weight = (
        min(max(neg_train / pos_train, 0.1), 50.0)
        if pos_train > 0 and neg_train > 0
        else 1.0
    )

    eval_metric = "auc" if len(np.unique(y_train)) == 2 else "logloss"
    model = XGBClassifier(
        n_estimators=100,
        max_depth=6,
        learning_rate=0.1,
        scale_pos_weight=scale_pos_weight,
        random_state=42,
        eval_metric=eval_metric,
    )
    model.fit(X_train, y_train)

    metrics = {
        "samples": total,
        "denied": denied_count,
        "approved": approved_count,
    }

    if len(y_test) > 0:
        y_pred = model.predict(X_test)
        report = classification_report(
            y_test, y_pred, output_dict=True, zero_division=0
        )
        metrics["classification_report"] = report

        y_pred_proba = model.predict_proba(X_test)[:, 1]
        if len(np.unique(y_test)) == 2:
            metrics["auc_roc"] = float(roc_auc_score(y_test, y_pred_proba))

    model_dir = get_model_dir(model_dir_override)
    model_dir.mkdir(parents=True, exist_ok=True)

    model_path = model_dir / "denial_predictor_v1.joblib"
    feature_names_path = model_dir / "feature_names_v1.json"
    encoders_path = model_dir / "encoders_v1.joblib"

    _atomic_write_bytes(model_path, lambda p: joblib.dump(model, str(p)))
    _atomic_write_bytes(encoders_path, lambda p: joblib.dump(encoders, str(p)))
    _atomic_write_bytes(
        feature_names_path,
        lambda p: p.write_text(json.dumps(list(X.columns)), encoding="utf-8"),
    )

    return {
        "status": "success",
        "model_path": str(model_path),
        "encoders_path": str(encoders_path),
        "feature_names_path": str(feature_names_path),
        "features": list(X.columns),
        "metrics": metrics,
    }


def parse_args(argv=None):
    parser = argparse.ArgumentParser(description="Train claim denial predictor")
    parser.add_argument("data_file", nargs="?", help="Path to normalized claims JSON")
    parser.add_argument(
        "--stdin", action="store_true", help="Read training JSON from stdin"
    )
    parser.add_argument(
        "--model-dir", default=None, help="Override output model directory"
    )
    return parser.parse_args(argv)


def _json_default(obj):
    try:
        return float(obj)
    except (TypeError, ValueError):
        return str(obj)


def main(argv=None):
    args = parse_args(argv)
    try:
        df = load_input_data(args)
        result = train_and_save(df, args.model_dir)
        print(json.dumps(result, default=_json_default))
    except Exception as exc:
        print(json.dumps({"status": "error", "error": str(exc)}))
        sys.exit(1)


if __name__ == "__main__":
    main()
