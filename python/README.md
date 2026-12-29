# Medicine-AI Python ML Services

Scripts in this directory are invoked by PHP services via `App\Services\PythonProcessRunner`
using `Symfony\Component\Process\Process` (no shell interpolation). Inputs are passed as
JSON on stdin (`--stdin`), and outputs are single JSON objects on stdout.

## Scripts

| Script | Purpose | PHP Caller |
|---|---|---|
| `predict_denial.py` | Claim denial risk + SHAP/factor explanations | `ClaimDenialPredictionService` |
| `train_denial_predictor.py` | Train XGBoost denial model + deterministic encoders | `ClaimDenialPredictionService::trainModel()` |
| `predict_appeal_success.py` | Deterministic rule-based appeal success probability | `ClaimDenialPredictionService::predictAppealSuccess()` |
| `code_suggester.py` | ICD-10 / CPT code suggestions | `CodeSuggestionService` |
| `cpt_classifier.py` | Optional BioBERT CPT classifier training | Offline CLI |
| `icd10_ner.py` | Optional BioBERT ICD-10 NER training | Offline CLI |

`predict_appeal_success.py` uses only the Python standard library. The other prediction
scripts require packages listed in `python/requirements.txt`.

## Configuration

- `PYTHON_BINARY`: Python executable path (auto-detected if unset: `python3`/`python`).
- `PYTHON_PROCESS_TIMEOUT`: Default timeout in seconds (30).
- `PYTHON_TRAINING_TIMEOUT`: Training timeout in seconds (300).
- `PYTHON_MODEL_DIR`: Directory containing trained model artifacts (defaults to `<repo>/models`).

## Local Verification

```bash
python -m py_compile python/*.py
```
