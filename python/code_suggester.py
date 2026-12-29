#!/usr/bin/env python3
"""
Medical Coding Suggester (ICD-10 NER + CPT Classification)

Input: JSON via --stdin ({"clinical_text": "..."} or raw text), positional text,
       or --file <path>.
Output: Single JSON object with suggested_icd10 and suggested_cpt lists.
"""

import argparse
import json
import os
import sys
from functools import lru_cache
from pathlib import Path

SCRIPT_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = SCRIPT_DIR.parent


def get_model_paths():
    model_base = Path(
        os.getenv("DENIAL_MODEL_DIR", str(PROJECT_ROOT / "models"))
    ).resolve()
    icd10_model = Path(
        os.getenv("ICD10_NER_MODEL_PATH", str(model_base / "icd10_ner"))
    ).resolve()
    cpt_model = Path(
        os.getenv("CPT_CLASSIFIER_MODEL_PATH", str(model_base / "cpt_classifier"))
    ).resolve()
    icd10_codes = Path(
        os.getenv("ICD10_CODES_FILE", str(SCRIPT_DIR / "icd10_codes.json"))
    ).resolve()
    cpt_codes = Path(
        os.getenv("CPT_CODES_FILE", str(SCRIPT_DIR / "cpt_codes.json"))
    ).resolve()
    max_text = int(os.getenv("MAX_TEXT_LENGTH", "10000"))
    return icd10_model, cpt_model, icd10_codes, cpt_codes, max_text


@lru_cache(maxsize=1)
def load_resources():
    icd10_model_path, cpt_model_path, icd10_file, cpt_file, _ = get_model_paths()

    missing = []
    if not icd10_model_path.is_dir():
        missing.append(f"ICD-10 model directory ({icd10_model_path.name})")
    if not cpt_model_path.is_dir():
        missing.append(f"CPT model directory ({cpt_model_path.name})")
    if not icd10_file.is_file():
        missing.append(f"ICD-10 codes mapping ({icd10_file.name})")
    if not cpt_file.is_file():
        missing.append(f"CPT codes mapping ({cpt_file.name})")

    if missing:
        raise RuntimeError(
            "Code suggestion ML resources are not installed: " + ", ".join(missing)
        )

    try:
        from transformers import (
            AutoModelForSequenceClassification,
            AutoModelForTokenClassification,
            AutoTokenizer,
            pipeline,
        )
    except ImportError as exc:
        raise RuntimeError(
            f"Required Python ML dependency is not installed: {exc.name}"
        ) from exc

    with open(icd10_file, "r", encoding="utf-8") as f:
        icd10_map = json.load(f)
    with open(cpt_file, "r", encoding="utf-8") as f:
        cpt_map = json.load(f)

    icd10_tokenizer = AutoTokenizer.from_pretrained(str(icd10_model_path))
    icd10_model = AutoModelForTokenClassification.from_pretrained(
        str(icd10_model_path)
    )
    icd10_ner = pipeline(
        "token-classification",
        model=icd10_model,
        tokenizer=icd10_tokenizer,
        aggregation_strategy="simple",
    )

    cpt_tokenizer = AutoTokenizer.from_pretrained(str(cpt_model_path))
    cpt_model = AutoModelForSequenceClassification.from_pretrained(
        str(cpt_model_path)
    )
    cpt_classifier = pipeline(
        "text-classification", model=cpt_model, tokenizer=cpt_tokenizer
    )

    return icd10_ner, icd10_map, cpt_classifier, cpt_map


def suggest_codes(clinical_text: str) -> dict:
    icd10_ner, icd10_map, cpt_classifier, cpt_map = load_resources()
    warnings = []

    suggested_icd10 = []
    try:
        icd10_entities = icd10_ner(clinical_text)
        seen_icd = set()
        for entity in icd10_entities:
            word = entity.get("word")
            if not word:
                continue
            code = str(word).strip()
            if code and code in icd10_map and code not in seen_icd:
                seen_icd.add(code)
                suggested_icd10.append(
                    {
                        "code": code,
                        "description": icd10_map.get(code, "Unknown description"),
                    }
                )
    except Exception as exc:
        warnings.append(f"ICD-10 prediction failed: {exc}")

    suggested_cpt = []
    try:
        cpt_result = cpt_classifier(clinical_text)
        if cpt_result and len(cpt_result) > 0:
            cpt_label = str(cpt_result[0].get("label", "")).strip()
            if cpt_label and cpt_label in cpt_map:
                suggested_cpt.append(
                    {
                        "code": cpt_label,
                        "description": cpt_map.get(cpt_label, "Unknown description"),
                    }
                )
    except Exception as exc:
        warnings.append(f"CPT prediction failed: {exc}")

    if len(warnings) == 2:
        raise RuntimeError("; ".join(warnings))

    result = {
        "suggested_icd10": suggested_icd10,
        "suggested_cpt": suggested_cpt,
    }
    if warnings:
        result["warnings"] = warnings
    return result


def _sanitize_text(text: str) -> str:
    cleaned = text.replace("\0", "").replace("\r", " ").replace("\n", " ")
    return " ".join(cleaned.split())


def read_clinical_text(args) -> str:
    if args.text:
        return args.text
    if args.file:
        with open(args.file, "r", encoding="utf-8") as f:
            raw = f.read()
    elif args.stdin or not sys.stdin.isatty():
        raw = sys.stdin.read()
    else:
        raise ValueError("No clinical text provided")

    stripped = raw.strip()
    if not stripped:
        raise ValueError("No clinical text provided")

    if stripped.startswith("{") and stripped.endswith("}"):
        try:
            parsed = json.loads(stripped)
            if isinstance(parsed, dict) and "clinical_text" in parsed:
                return str(parsed.get("clinical_text") or "")
        except json.JSONDecodeError:
            pass

    return raw


def parse_args(argv=None):
    parser = argparse.ArgumentParser(description="Suggest ICD-10 and CPT codes")
    parser.add_argument("text", nargs="?", help="Clinical text argument")
    parser.add_argument("--stdin", action="store_true", help="Read JSON/text from stdin")
    parser.add_argument("--file", default=None, help="Read clinical text from file")
    return parser.parse_args(argv)


def main(argv=None):
    args = parse_args(argv)
    _, _, _, _, max_text_length = get_model_paths()

    try:
        clinical_text = _sanitize_text(read_clinical_text(args))
        if not clinical_text:
            raise ValueError("Clinical text cannot be empty")
        if len(clinical_text) > max_text_length:
            raise ValueError(
                f"Clinical text too long (max {max_text_length} characters)"
            )

        result = suggest_codes(clinical_text)
        print(json.dumps(result))
    except Exception as exc:
        print(json.dumps({"error": str(exc)}))
        sys.exit(1)


if __name__ == "__main__":
    main()
