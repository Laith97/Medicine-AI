<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetCodeSuggestionsRequest;
use App\Http\Requests\PredictDenialRequest;
use App\Http\Requests\SuggestCodesRequest;
use App\Models\Claim;
use App\Models\User;
use App\Services\ClaimDenialPredictionService;
use App\Services\CodeSuggestionService;
use App\Services\UnderpaymentDetectionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class BillingController extends Controller
{
    protected CodeSuggestionService $codeSuggestionService;
    protected ClaimDenialPredictionService $denialPredictionService;
    protected UnderpaymentDetectionService $underpaymentDetectionService;

    public function __construct(
        CodeSuggestionService $codeSuggestionService,
        ClaimDenialPredictionService $denialPredictionService,
        UnderpaymentDetectionService $underpaymentDetectionService
    ) {
        $this->codeSuggestionService = $codeSuggestionService;
        $this->denialPredictionService = $denialPredictionService;
        $this->underpaymentDetectionService = $underpaymentDetectionService;
    }

    public function suggestCodes(SuggestCodesRequest $request): JsonResponse
    {
        $clinicalText = $request->clinical_text;
        $suggestions = $this->codeSuggestionService->suggestCodes($clinicalText);

        if (isset($suggestions['error'])) {
            return response()->json(['error' => $suggestions['error']], 503);
        }

        return response()->json([
            'encounter_id' => $request->input('encounter_id'),
            'suggested_icd10' => $suggestions['suggested_icd10'] ?? [],
            'suggested_cpt' => $suggestions['suggested_cpt'] ?? [],
        ]);
    }

    /**
     * Predict claim denial risk
     */
    public function predictDenial(PredictDenialRequest $request): JsonResponse
    {
        $claimId = $request->claim_id;

        // Find the claim
        $claim = Claim::where('claim_id', $claimId)->first();

        if (!$claim) {
            return response()->json([
                'error' => 'Claim not found'
            ], 404);
        }

        if (!$this->canAccessClaim($claim, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Predict denial risk
        $prediction = $this->denialPredictionService->predictDenialRisk($claim);

        if (isset($prediction['error']) || !isset($prediction['denial_risk']) || !is_numeric($prediction['denial_risk'])) {
            return response()->json([
                'error' => 'Prediction failed: ' . ($prediction['error'] ?? 'service unavailable')
            ], 503);
        }

        return response()->json($prediction);
    }

    /**
     * Get underpayment information for a specific claim
     */
    public function getUnderpayments(Request $request, string $claimId): JsonResponse
    {
        // Find the claim
        $claim = Claim::where('claim_id', $claimId)->first();

        if (!$claim) {
            return response()->json([
                'error' => 'Claim not found'
            ], 404);
        }

        if (!$this->canAccessClaim($claim, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Get underpayment data
        $underpaymentData = $this->underpaymentDetectionService->getUnderpaymentData($claim);
        $isUnderpayment = $this->underpaymentDetectionService->isUnderpayment($claim);

        return response()->json([
            'claim_id' => $underpaymentData['claim_id'],
            'expected' => $underpaymentData['expected'],
            'paid' => $underpaymentData['paid'],
            'variance' => $underpaymentData['variance'],
            'is_underpayment' => $isUnderpayment,
            'threshold_percentage' => $this->underpaymentDetectionService->getThresholdPercentage(),
        ]);
    }

    /**
     * Get AI-powered code suggestions for clinical description
     */
    public function getCodeSuggestions(GetCodeSuggestionsRequest $request): JsonResponse
    {
        try {
            $suggestions = $this->codeSuggestionService->suggestCodes($request->description);

            if (isset($suggestions['error'])) {
                return response()->json(['error' => $suggestions['error']], 503);
            }

            return response()->json([
                'icd10_codes' => $suggestions['suggested_icd10'] ?? [],
                'cpt_codes' => $suggestions['suggested_cpt'] ?? [],
            ]);
        } catch (\Throwable $e) {
            Log::error('Code suggestion request failed', ['error' => $e->getMessage()]);
            return response()->json([
                'error' => 'Failed to generate code suggestions'
            ], 500);
        }
    }

    /**
     * Get denial risk prediction for claim data
     */
    public function getDenialPrediction(PredictDenialRequest $request): JsonResponse
    {
        $claimId = $request->claim_id;

        // Find the claim
        $claim = Claim::where('claim_id', $claimId)->first();

        if (!$claim) {
            return response()->json([
                'error' => 'Claim not found'
            ], 404);
        }

        if (!$this->canAccessClaim($claim, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $prediction = $this->denialPredictionService->predictDenialRisk($claim);

            if (isset($prediction['error']) || !isset($prediction['denial_risk']) || !is_numeric($prediction['denial_risk'])) {
                return response()->json([
                    'error' => 'Prediction failed: ' . ($prediction['error'] ?? 'service unavailable')
                ], 503);
            }

            $risk = (float) $prediction['denial_risk'];

            return response()->json([
                'risk_probability' => $risk,
                'explanations' => $prediction['top_factors'] ?? [],
                'risk_level' => $this->getRiskLevel($risk),
            ]);
        } catch (\Throwable $e) {
            Log::error('Denial prediction request failed', [
                'claim_id' => $claim->claim_id,
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'error' => 'Failed to predict denial risk'
            ], 500);
        }
    }

    /**
     * Verify that the authenticated user is allowed to access the claim's billing data.
     */
    private function canAccessClaim(Claim $claim, ?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $effectiveRole = method_exists($user, 'getEffectiveRole') ? $user->getEffectiveRole() : $user->role;

        if ($user->role === 'admin' || $effectiveRole === 'admin') {
            return true;
        }

        if ($user->role === 'hospital_admin' && $user->hospital_id !== null) {
            if ($claim->hospital_id !== null && (int) $claim->hospital_id === (int) $user->hospital_id) {
                return true;
            }

            $claim->loadMissing('doctor');
            return $claim->doctor !== null && (int) $claim->doctor->hospital_id === (int) $user->hospital_id;
        }

        if ($effectiveRole === 'doctor' || $user->role === 'doctor' || $user->is_sub_user) {
            $effectiveDoctor = method_exists($user, 'getEffectiveDoctorUser')
                ? $user->getEffectiveDoctorUser()
                : $user;

            return $effectiveDoctor !== null
                && $claim->doctor_id !== null
                && (int) $claim->doctor_id === (int) $effectiveDoctor->id;
        }

        if ($user->role === 'patient') {
            return $claim->patient_id !== null && (int) $claim->patient_id === (int) $user->id;
        }

        return false;
    }

    /**
     * Get risk level based on probability
     */
    private function getRiskLevel(float $probability): string
    {
        if ($probability >= 0.7) {
            return 'high';
        } elseif ($probability >= 0.4) {
            return 'medium';
        } else {
            return 'low';
        }
    }
}
