#!/usr/bin/env python3
"""
Claim Denial Prediction Script

Loads a trained XGBoost model and predicts denial risk for a claim.
Uses SHAP (with feature-importance fallback) to explain top contributing factors.

Input: JSON via --stdin (preferred) or positional <claim_data.json> file.
Output: Single JSON object on stdout.
"""

import argparse
import hashlib
import json
import math
import os
import sys
from datetime import datetime
from pathlib import Path

DEFAULT_GENDER_MAPPING = {
    "male": 0,
    "female": 1,
    "other": 2,
    "unknown": 3,
}

DEFAULT_ENCODERS = {
    "gender_mapping": DEFAULT_GENDER_MAPPING,
    "payer_mapping": {"unknown": 0},
    "default_age": 35.0,
    "default_claim_length": 7.0,
}


def get_model_dir(override=None) -> Path:
    if override:
        return Path(override).resolve()
    env_dir = os.getenv("DENIAL_MODEL_DIR")
    if env_dir:
        return Path(env_dir).resolve()
    return Path(__file__).resolve().parent.parent / "models"


def _safe_float(value, default):
    try:
        if value is None:
            return float(default)
        num = float(value)
        if math.isnan(num) or math.isinf(num):
            return float(default)
        return num
    except (TypeError, ValueError):
        return float(default)


def _safe_int(value, default=0):
    return int(round(_safe_float(value, default)))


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


def encode_gender(raw_gender, gender_mapping=None) -> int:
    """Encode gender deterministically, safely handling None/unknown values."""
    mapping = gender_mapping or DEFAULT_GENDER_MAPPING
    normalized = str(raw_gender).strip().lower() if raw_gender is not None else "unknown"
    if not normalized:
        normalized = "unknown"
    if normalized not in mapping:
        normalized = "unknown"
    return int(mapping.get(normalized, mapping.get("unknown", 3)))


def encode_payer(raw_payer, payer_mapping=None) -> int:
    """
    Encode payer deterministically.

    Uses saved training mapping when available, otherwise falls back to a
    deterministic SHA-256 bucket (never Python's randomized hash()).
    """
    normalized = str(raw_payer).strip().lower() if raw_payer is not None else "unknown"
    if not normalized:
        normalized = "unknown"

    if payer_mapping and normalized in payer_mapping:
        return int(payer_mapping[normalized])

    if payer_mapping and "unknown" in payer_mapping and len(payer_mapping) > 1:
        return int(payer_mapping["unknown"])

    digest = hashlib.sha256(normalized.encode("utf-8")).hexdigest()
    return int(digest[:8], 16) % 100


def load_model(model_dir=None):
    """Load trained model, feature names, and optional deterministic encoders."""
    model_dir_path = get_model_dir(model_dir)
    model_path = model_dir_path / "denial_predictor_v1.joblib"
    feature_names_path = model_dir_path / "feature_names_v1.json"
    encoders_path = model_dir_path / "encoders_v1.joblib"

    if not model_path.is_file():
        raise FileNotFoundError(f"Model file not found: {model_path.name}")
    if not feature_names_path.is_file():
        raise FileNotFoundError(f"Feature names file not found: {feature_names_path.name}")

    try:
        import joblib
    except ImportError as exc:
        raise RuntimeError("Required Python ML dependency is not installed: joblib") from exc

    model = joblib.load(str(model_path))

    with open(feature_names_path, "r", encoding="utf-8") as f:
        feature_names = json.load(f)

    if not isinstance(feature_names, list) or not feature_names:
        raise ValueError("Invalid feature names file")

    encoders = dict(DEFAULT_ENCODERS)
    if encoders_path.is_file():
        loaded_encoders = joblib.load(str(encoders_path))
        if isinstance(loaded_encoders, dict):
            encoders.update(loaded_encoders)

    return model, feature_names, encoders


def engineer_features_single(claim_data, encoders=None):
    """Engineer numeric features for a single claim (stdlib-only)."""
    enc = encoders or DEFAULT_ENCODERS
    features = {}

    default_age = _safe_float(enc.get("default_age"), 35.0)
    features["patient_age"] = _safe_float(claim_data.get("patient_age"), default_age)
    features["patient_gender_encoded"] = encode_gender(
        claim_data.get("patient_gender"), enc.get("gender_mapping")
    )

    icd10_codes = claim_data.get("icd10_codes")
    features["icd10_count"] = (
        len(icd10_codes) if isinstance(icd10_codes, (list, tuple, set)) else 0
    )

    cpt_codes = claim_data.get("cpt_codes")
    features["cpt_count"] = (
        len(cpt_codes) if isinstance(cpt_codes, (list, tuple, set)) else 0
    )

    features["payer_encoded"] = encode_payer(
        claim_data.get("payer"), enc.get("payer_mapping")
    )
    features["provider_id"] = _safe_int(claim_data.get("primary_doctor_id"), 0)
    features["claim_amount"] = _safe_float(claim_data.get("expected_amount"), 0.0)

    default_length = _safe_float(enc.get("default_claim_length"), 7.0)
    claim_length = calculate_claim_length(
        claim_data.get("service_date"), claim_data.get("submission_date")
    )
    features["claim_length"] = (
        float(claim_length) if claim_length is not None else default_length
    )

    return features


def get_readable_factor_name(factor_name, value):
    """Convert feature names to readable descriptions."""
    if factor_name == "patient_age":
        return f"Patient Age: {_safe_int(value)} years"
    if factor_name == "patient_gender_encoded":
        genders = {0: "Male", 1: "Female", 2: "Other", 3: "Unknown"}
        return f"Patient Gender: {genders.get(_safe_int(value), 'Unknown')}"
    if factor_name == "icd10_count":
        return f"Number of ICD-10 Codes: {_safe_int(value)}"
    if factor_name == "cpt_count":
        return f"Number of CPT Codes: {_safe_int(value)}"
    if factor_name == "payer_encoded":
        return f"Payer Type: Encoded value {_safe_int(value)}"
    if factor_name == "provider_id":
        return f"Provider ID: {_safe_int(value)}"
    if factor_name == "claim_amount":
        return f"Expected Claim Amount: {_safe_float(value, 0.0):.2f}"
    if factor_name == "claim_length":
        return f"Claim Processing Time: {_safe_int(value)} days"
    return f"{factor_name}: {value}"


def _importance_fallback(model, features_row, feature_names, top_n):
    """Fallback explanations using model feature_importances_ when SHAP fails."""
    import numpy as np

    importances = getattr(model, "feature_importances_", None)
    if importances is None:
        return []

    values = np.asarray(importances, dtype=float).reshape(-1)
    if values.size != len(feature_names):
        return []

    k = min(top_n, len(feature_names))
    top_indices = np.argsort(values)[-k:][::-1]
    factors = []
    for idx in top_indices:
        factor_name = feature_names[idx]
        feature_value = float(features_row.iloc[0, idx])
        factors.append(
            {
                "factor": get_readable_factor_name(factor_name, feature_value),
                "importance": float(values[idx]),
                "value": feature_value,
            }
        )
    return factors


def get_top_factors(model, features_df, feature_names, top_n=5):
    """Get top contributing factors using SHAP with safe fallback."""
    import numpy as np

    try:
        import shap

        explainer = shap.TreeExplainer(model)
        shap_values = explainer.shap_values(features_df)

        if isinstance(shap_values, list):
            shap_values = shap_values[-1]

        arr = np.asarray(shap_values, dtype=float)
        if arr.ndim == 3:
            arr = arr[1] if arr.shape[0] > 1 else arr[0]
            arr = arr[0]
        elif arr.ndim == 2:
            arr = arr[0]
        arr = arr.reshape(-1)

        if arr.size != len(feature_names):
            return _importance_fallback(model, features_df, feature_names, top_n)

        feature_importance = np.abs(arr)
        k = min(top_n, len(feature_names))
        top_indices = np.argsort(feature_importance)[-k:][::-1]

        top_factors = []
        for idx in top_indices:
            factor_name = feature_names[idx]
            importance = float(feature_importance[idx])
            feature_value = float(features_df.iloc[0, idx])
            top_factors.append(
                {
                    "factor": get_readable_factor_name(factor_name, feature_value),
                    "importance": importance,
                    "value": feature_value,
                }
            )
        return top_factors
    except Exception as exc:
        print(f"SHAP analysis failed: {exc}", file=sys.stderr)
        return _importance_fallback(model, features_df, feature_names, top_n)


def read_input(args) -> dict:
    if getattr(args, "stdin", False):
        raw = sys.stdin.read()
        if not raw.strip():
            raise ValueError("No claim data provided on stdin")
        data = json.loads(raw)
    elif args.data_file:
        with open(args.data_file, "r", encoding="utf-8") as f:
            data = json.load(f)
    else:
        raise ValueError("No input provided (use --stdin or pass a claim JSON file)")

    if not isinstance(data, dict):
        raise ValueError("Claim data must be a JSON object")
    return data


def parse_args(argv=None):
    parser = argparse.ArgumentParser(description="Predict claim denial risk")
    parser.add_argument("data_file", nargs="?", help="Path to claim JSON file")
    parser.add_argument(
        "--stdin", action="store_true", help="Read claim JSON from stdin"
    )
    parser.add_argument(
        "--model-dir", default=None, help="Override directory containing trained models"
    )
    return parser.parse_args(argv)


def main(argv=None):
    args = parse_args(argv)
    claim_data = {}

    try:
        claim_data = read_input(args)
        model, feature_names, encoders = load_model(args.model_dir)

        try:
            import pandas as pd
        except ImportError as exc:
            raise RuntimeError(
                f"Required Python ML dependency is not installed: {exc.name}"
            ) from exc

        features = engineer_features_single(claim_data, encoders)
        features_df = pd.DataFrame([features])

        missing = [name for name in feature_names if name not in features_df.columns]
        if missing:
            raise ValueError(f"Missing required features: {', '.join(missing)}")

        features_df = features_df[feature_names].astype(float)

        denial_probability = float(model.predict_proba(features_df)[0, 1])
        denial_probability = max(0.0, min(1.0, denial_probability))

        top_factors = get_top_factors(model, features_df, feature_names)

        response = {
            "claim_id": claim_data.get("claim_id"),
            "denial_risk": denial_probability,
            "top_factors": top_factors,
        }
        print(json.dumps(response))
    except Exception as exc:
        error_response = {
            "error": str(exc),
            "claim_id": claim_data.get("claim_id") if isinstance(claim_data, dict) else None,
            "denial_risk": None,
            "top_factors": [],
        }
        print(json.dumps(error_response))
        sys.exit(1)


if __name__ == "__main__":
    main()
