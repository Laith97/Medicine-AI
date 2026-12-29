<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ClaimDenialPredictionService
{
    protected PythonProcessRunner $pythonRunner;

    public function __construct(?PythonProcessRunner $pythonRunner = null)
    {
        $this->pythonRunner = $pythonRunner ?? new PythonProcessRunner();
    }

    /**
     * Predict denial risk for a claim
     */
    public function predictDenialRisk(Claim $claim): array
    {
        try {
            $claimData = $this->prepareClaimData($claim);

            // Evaluate payer rules and include violations in prediction
            $ruleViolations = $this->evaluateRuleViolations($claim);
            $claimData['rule_violations'] = $ruleViolations;

            // Call Python prediction script via stdin JSON (no temp PHI files)
            $result = $this->callPredictionScript($claimData);

            if (!isset($result['denial_risk']) || !is_numeric($result['denial_risk'])) {
                throw new \RuntimeException('Prediction response missing denial risk');
            }

            $result['denial_risk'] = max(0.0, min(1.0, (float) $result['denial_risk']));

            // Enhance result with rule violation information
            if (isset($result['top_factors']) && is_array($result['top_factors'])) {
                $ruleFactors = $this->extractRuleViolationFactors($ruleViolations);
                $result['top_factors'] = array_merge($ruleFactors, $result['top_factors']);
            } else {
                $result['top_factors'] = $this->extractRuleViolationFactors($ruleViolations);
            }

            return $result;
        } catch (\Throwable $e) {
            Log::error('Claim denial prediction failed', [
                'claim_id' => $claim->claim_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'claim_id' => $claim->claim_id,
                'denial_risk' => null,
                'top_factors' => [],
                'error' => $this->safeErrorMessage($e),
            ];
        }
    }

    /**
     * Prepare claim data with patient demographics
     */
    private function prepareClaimData(Claim $claim): array
    {
        $patient = $claim->patient;

        return [
            'claim_id' => $claim->claim_id,
            'patient_id' => $claim->patient_id,
            'patient_age' => $patient ? $patient->age : null,
            'patient_gender' => $patient ? $patient->gender : null,
            'primary_doctor_id' => $patient ? $patient->primary_doctor_id : null,
            'diagnosis_text' => $claim->diagnosis_text,
            'procedure_text' => $claim->procedure_text,
            'icd10_codes' => $claim->icd10_codes ?? [],
            'cpt_codes' => $claim->cpt_codes ?? [],
            'payer' => $claim->payer,
            'expected_amount' => $claim->expected_amount,
            'service_date' => $claim->service_date?->format('Y-m-d'),
            'submission_date' => $claim->submission_date?->format('Y-m-d'),
        ];
    }

    /**
     * Call Python prediction script
     */
    private function callPredictionScript(array $claimData): array
    {
        return $this->pythonRunner->runJsonScript('predict_denial.py', $claimData);
    }

    /**
     * Train the model with historical data
     */
    public function trainModel(): bool
    {
        try {
            $claims = Claim::with('patient')->get();
            $normalizedData = app(ClaimDataNormalizationService::class)->generateNormalizedData($claims);
            $enrichedData = $this->enrichWithPatientData($normalizedData, $claims);

            $result = $this->pythonRunner->runJsonScript(
                'train_denial_predictor.py',
                ['claims' => $enrichedData],
                (int) config('services.python.training_timeout', 300)
            );

            Log::info('Model training completed', [
                'samples' => $result['samples'] ?? count($enrichedData),
                'status' => $result['status'] ?? 'success',
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('Model training failed', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Predict denial for claim data
     */
    public function predictDenial(array $data): array
    {
        try {
            $claimData = $this->preparePredictionData($data);
            $result = $this->callPredictionScript($claimData);

            return [
                'probability' => isset($result['denial_risk']) && is_numeric($result['denial_risk'])
                    ? max(0.0, min(1.0, (float) $result['denial_risk']))
                    : 0.0,
                'explanations' => is_array($result['top_factors'] ?? null) ? $result['top_factors'] : [],
            ];
        } catch (\Throwable $e) {
            Log::error('Claim denial prediction failed', [
                'error' => $e->getMessage(),
            ]);
            return [
                'probability' => 0.0,
                'explanations' => [],
            ];
        }
    }

    /**
     * Prepare prediction data from input array
     */
    private function preparePredictionData(array $data): array
    {
        return [
            'claim_id' => 'temp_' . time(),
            'patient_id' => null,
            'patient_age' => $data['patient_age'] ?? null,
            'patient_gender' => $data['patient_gender'] ?? null,
            'primary_doctor_id' => null,
            'diagnosis_text' => '',
            'procedure_text' => '',
            'icd10_codes' => $data['icd10_codes'] ?? [],
            'cpt_codes' => $data['cpt_codes'] ?? [],
            'payer' => '',
            'expected_amount' => $data['amount'] ?? 0,
            'service_date' => now()->format('Y-m-d'),
            'submission_date' => now()->format('Y-m-d'),
        ];
    }

    /**
     * Enrich normalized data with patient demographics without N+1 queries
     */
    private function enrichWithPatientData(array $claimsData, ?Collection $claims = null): array
    {
        $patientMap = [];
        if ($claims !== null) {
            foreach ($claims as $claim) {
                if ($claim->patient !== null) {
                    $patientMap[$claim->patient_id] = $claim->patient;
                }
            }
        }

        $enriched = [];

        foreach ($claimsData as $claim) {
            $patient = $patientMap[$claim['patient_id'] ?? null] ?? null;
            if ($patient === null && empty($patientMap) && !empty($claim['patient_id'])) {
                $patient = User::find($claim['patient_id']);
            }

            $enriched[] = array_merge($claim, [
                'patient_age' => $patient ? $patient->age : null,
                'patient_gender' => $patient ? $patient->gender : null,
                'primary_doctor_id' => $patient ? $patient->primary_doctor_id : null,
            ]);
        }

        return $enriched;
    }

    /**
     * Predict appeal success probability for a denied claim
     */
    public function predictAppealSuccess(Claim $claim, string $denialCategory): array
    {
        try {
            $appealData = $this->prepareAppealData($claim, $denialCategory);
            $result = $this->callAppealPredictionScript($appealData);

            if (!isset($result['probability']) || !is_numeric($result['probability'])) {
                throw new \RuntimeException('Appeal prediction response missing probability');
            }

            $result['probability'] = max(0.0, min(1.0, (float) $result['probability']));
            $result['confidence'] = isset($result['confidence']) && is_numeric($result['confidence'])
                ? max(0.0, min(1.0, (float) $result['confidence']))
                : 0.0;
            $result['reason'] = isset($result['reason']) && is_string($result['reason'])
                ? $result['reason']
                : 'Appeal success estimate';

            return $result;
        } catch (\Throwable $e) {
            Log::error('Appeal success prediction failed', [
                'claim_id' => $claim->claim_id,
                'denial_category' => $denialCategory,
                'error' => $e->getMessage(),
            ]);

            return [
                'probability' => 0.5,
                'reason' => 'AI appeal prediction unavailable; using default estimate',
                'confidence' => 0.0,
            ];
        }
    }

    /**
     * Prepare appeal prediction data
     */
    private function prepareAppealData(Claim $claim, string $denialCategory): array
    {
        $patient = $claim->patient;

        return [
            'claim_id' => $claim->claim_id,
            'patient_id' => $claim->patient_id,
            'patient_age' => $patient ? $patient->age : null,
            'patient_gender' => $patient ? $patient->gender : null,
            'primary_doctor_id' => $patient ? $patient->primary_doctor_id : null,
            'diagnosis_text' => $claim->diagnosis_text,
            'procedure_text' => $claim->procedure_text,
            'icd10_codes' => $claim->icd10_codes ?? [],
            'cpt_codes' => $claim->cpt_codes ?? [],
            'payer' => $claim->payer,
            'expected_amount' => $claim->expected_amount,
            'paid_amount' => $claim->paid_amount,
            'denial_category' => $denialCategory,
            'raw_denial_code' => $claim->raw_denial_code,
            'service_date' => $claim->service_date?->format('Y-m-d'),
            'denial_date' => $claim->updated_at?->format('Y-m-d'),
            'provider_name' => $claim->getAttribute('provider_name'),
            'facility_name' => $claim->getAttribute('facility_name'),
        ];
    }

    /**
     * Evaluate rule violations for a claim
     */
    private function evaluateRuleViolations(Claim $claim): array
    {
        try {
            $rulesEngine = app(PayerRulesEngine::class);
            $ruleResults = $rulesEngine->evaluateClaim($claim);

            $violations = [];
            foreach ($ruleResults as $result) {
                if (isset($result['actions'])) {
                    foreach ($result['actions'] as $action) {
                        if ($action['type'] === 'denial' || $action['type'] === 'warning') {
                            $violations[] = [
                                'rule_id' => $result['rule_id'],
                                'rule_type' => $result['rule_type'],
                                'action_type' => $action['type'],
                                'severity' => $action['severity'] ?? 'medium',
                                'message' => $action['message'] ?? 'Rule violation detected',
                                'reason' => $action['reason'] ?? null,
                            ];
                        }
                    }
                }
            }

            return $violations;
        } catch (\Throwable $e) {
            Log::error('Error evaluating rule violations', [
                'claim_id' => $claim->claim_id,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Extract rule violation factors for prediction
     */
    private function extractRuleViolationFactors(array $violations): array
    {
        $factors = [];

        foreach ($violations as $violation) {
            $factor = '';

            switch ($violation['action_type']) {
                case 'denial':
                    $factor = 'Critical rule violation: ' . $violation['message'];
                    break;
                case 'warning':
                    $factor = 'Rule warning: ' . $violation['message'];
                    break;
            }

            if ($factor) {
                $factors[] = $factor;
            }
        }

        return $factors;
    }

    /**
     * Call Python appeal prediction script
     */
    private function callAppealPredictionScript(array $appealData): array
    {
        return $this->pythonRunner->runJsonScript('predict_appeal_success.py', $appealData);
    }

    /**
     * Convert internal failures into safe client-facing messages.
     */
    private function safeErrorMessage(\Throwable $e): string
    {
        $message = strtolower($e->getMessage());

        if (str_contains($message, 'not found') || str_contains($message, 'not available') || str_contains($message, 'no such file')) {
            return 'Prediction model not available';
        }

        if (str_contains($message, 'timed out') || str_contains($message, 'timeout')) {
            return 'Prediction service timed out';
        }

        return 'Prediction service temporarily unavailable';
    }
}
