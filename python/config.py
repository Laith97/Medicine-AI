"""Configuration helpers for Medicine-AI Python ML scripts."""
import os
from pathlib import Path

SCRIPT_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = SCRIPT_DIR.parent
DEFAULT_MODEL_DIR = PROJECT_ROOT / "models"


def resolve_model_dir(model_dir=None) -> Path:
    """Resolve the model directory from CLI argument, environment, or project default."""
    if model_dir:
        return Path(model_dir).resolve()
    env_dir = os.getenv("DENIAL_MODEL_DIR")
    if env_dir:
        return Path(env_dir).resolve()
    return DEFAULT_MODEL_DIR


MODEL_DIR = resolve_model_dir()

ICD10_NER_MODEL_PATH = Path(
    os.getenv("ICD10_NER_MODEL_PATH", str(MODEL_DIR / "icd10_ner"))
)
CPT_CLASSIFIER_MODEL_PATH = Path(
    os.getenv("CPT_CLASSIFIER_MODEL_PATH", str(MODEL_DIR / "cpt_classifier"))
)
DENIAL_PREDICTOR_MODEL_PATH = MODEL_DIR / "denial_predictor_v1.joblib"
FEATURE_NAMES_PATH = MODEL_DIR / "feature_names_v1.json"
ENCODERS_PATH = MODEL_DIR / "encoders_v1.joblib"

ICD10_CODES_FILE = Path(
    os.getenv("ICD10_CODES_FILE", str(SCRIPT_DIR / "icd10_codes.json"))
)
CPT_CODES_FILE = Path(
    os.getenv("CPT_CODES_FILE", str(SCRIPT_DIR / "cpt_codes.json"))
)

MAX_TEXT_LENGTH = int(os.getenv("MAX_TEXT_LENGTH", "10000"))
MAX_BATCH_SIZE = int(os.getenv("MAX_BATCH_SIZE", "32"))

DEVICE = os.getenv("DEVICE", "cpu")
