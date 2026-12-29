#!/usr/bin/env python3
"""
Appeal Success Probability Prediction Script

Provides a deterministic, domain-calibrated appeal success estimate for denied
claims using standard-library-only logic (no external ML dependencies required).

Input: JSON via --stdin (preferred) or positional <appeal_data.json> file.
Output: Single JSON object: {probability, confidence, reason, denial_category, factors}
"""

import argparse
import json
import sys
from datetime import datetime

BASE_RATES = {
    "coding_error": 0.82,
    "documentation_missing": 0.76,
    "timely_filing": 0.70,
    "duplicate_claim": 0.64,
    "medical_necessity": 0.58,
    "coverage_issue": 0.32,
    "other": 0.45,
}


def normalize_category(value) -> str:
    if value is None:
        return "other"
    key = str(value).strip().lower().replace("-", "_").replace(" ", "_")
    return key if key in BASE_RATES else "other"


def parse_date(value):
    if not value:
        return None
    text = str(value).strip()
    if len(text) < 10:
        return None
    try:
        return datetime.strptime(text[:10], "%Y-%m-%d")
    except (ValueError, TypeError):
        return None


def safe_float(value, default=None):
    try:
        if value is None or value == "":
            return default
        return float(value)
    except (TypeError, ValueError):
        return default


def code_count(value) -> int:
    if isinstance(value, (list, tuple, set)):
        return len(value)
    if isinstance(value, str) and value.strip():
        return len([part for part in value.replace(";", ",").split(",") if part.strip()])
    return 0


def predict_appeal_success(data: dict) -> dict:
    category = normalize_category(data.get("denial_category"))
    probability = BASE_RATES[category]
    factors = [
        {
            "factor": f"Base category rate ({category})",
            "impact": round(probability, 4),
            "direction": "positive" if probability >= 0.5 else "negative",
        }
    ]
    confidence = 0.50

    # 1. Timeliness relative to denial/service date
    denial_dt = parse_date(data.get("denial_date")) or parse_date(data.get("service_date"))
    if denial_dt is not None:
        confidence += 0.12
        days_elapsed = max(0, (datetime.now() - denial_dt).days)
        if days_elapsed <= 30:
            impact = 0.06
            factor_name = f"Filed promptly ({days_elapsed} days)"
        elif days_elapsed <= 90:
            impact = 0.0
            factor_name = f"Within standard appeal window ({days_elapsed} days)"
        elif days_elapsed <= 180:
            impact = -0.14
            factor_name = f"Appeal window aging ({days_elapsed} days)"
        else:
            impact = -0.28
            factor_name = f"Late appeal timeline risk ({days_elapsed} days)"

        if impact != 0.0:
            probability += impact
            factors.append(
                {
                    "factor": factor_name,
                    "impact": round(impact, 4),
                    "direction": "positive" if impact > 0 else "negative",
                }
            )

    # 2. Clinical documentation & coding completeness
    icd_count = code_count(data.get("icd10_codes"))
    cpt_count = code_count(data.get("cpt_codes"))
    diagnosis_text = str(data.get("diagnosis_text") or "").strip()
    procedure_text = str(data.get("procedure_text") or "").strip()

    if icd_count > 0 and cpt_count > 0:
        confidence += 0.10
        bonus = 0.05
        if len(diagnosis_text) >= 10 and len(procedure_text) >= 10:
            bonus += 0.04
            factor_name = "Complete codes and clinical documentation"
        else:
            factor_name = "ICD-10 and CPT codes present"
        probability += bonus
        factors.append(
            {
                "factor": factor_name,
                "impact": round(bonus, 4),
                "direction": "positive",
            }
        )
    elif icd_count > 0 or cpt_count > 0:
        penalty = -0.04
        probability += penalty
        factors.append(
            {
                "factor": "Partial coding present (missing ICD-10 or CPT)",
                "impact": penalty,
                "direction": "negative",
            }
        )
    else:
        penalty = -0.12
        probability += penalty
        factors.append(
            {
                "factor": "No ICD-10 or CPT codes attached",
                "impact": penalty,
                "direction": "negative",
            }
        )

    # 3. Claim amount sanity
    expected = safe_float(data.get("expected_amount"))
    if expected is not None and expected > 0:
        confidence += 0.04
        if expected > 10000 and category in {"documentation_missing", "coding_error"}:
            impact = -0.05
            probability += impact
            factors.append(
                {
                    "factor": "High-value claim requires stronger documentation",
                    "impact": impact,
                    "direction": "negative",
                }
            )

    # 4. Payer-specific adjustments
    payer = str(data.get("payer") or "").strip().lower()
    if payer:
        confidence += 0.04
        if ("medicare" in payer or "medicaid" in payer) and category in {
            "timely_filing",
            "medical_necessity",
        }:
            impact = 0.03
            probability += impact
            factors.append(
                {
                    "factor": "Regulated payer appeal rights",
                    "impact": impact,
                    "direction": "positive",
                }
            )

    # 5. Provider / facility attribution
    if data.get("provider_name") and data.get("facility_name"):
        confidence += 0.03
        impact = 0.02
        probability += impact
        factors.append(
            {
                "factor": "Complete provider and facility attribution",
                "impact": impact,
                "direction": "positive",
            }
        )

    probability = round(max(0.05, min(0.95, probability)), 4)
    confidence = round(max(0.35, min(0.90, confidence)), 4)

    top_factors = sorted(factors, key=lambda item: abs(item["impact"]), reverse=True)[:4]
    reason = (
        f"Estimated {int(round(probability * 100))}% appeal success for "
        f"{category} denial based on timeline, coding completeness, and claim value."
    )

    return {
        "probability": probability,
        "confidence": confidence,
        "reason": reason,
        "denial_category": category,
        "factors": top_factors,
    }


def read_input(args) -> dict:
    if getattr(args, "stdin", False):
        raw = sys.stdin.read()
        if not raw.strip():
            raise ValueError("No appeal data provided on stdin")
        data = json.loads(raw)
    elif args.data_file:
        with open(args.data_file, "r", encoding="utf-8") as f:
            data = json.load(f)
    else:
        raise ValueError("No input provided (use --stdin or pass a JSON file)")

    if not isinstance(data, dict):
        raise ValueError("Appeal data must be a JSON object")
    return data


def parse_args(argv=None):
    parser = argparse.ArgumentParser(description="Predict appeal success probability")
    parser.add_argument("data_file", nargs="?", help="Path to appeal JSON file")
    parser.add_argument("--stdin", action="store_true", help="Read JSON from stdin")
    return parser.parse_args(argv)


def main(argv=None):
    args = parse_args(argv)
    try:
        data = read_input(args)
        result = predict_appeal_success(data)
        print(json.dumps(result))
    except Exception as exc:
        print(json.dumps({"error": str(exc)}))
        sys.exit(1)


if __name__ == "__main__":
    main()
