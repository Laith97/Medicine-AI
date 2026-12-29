<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Appointment;
use App\Models\PatientRiskScore;
use App\Services\PredictiveAnalyticsService;
use App\Services\FeatureExtractor;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PredictionController extends Controller
{
    private PredictiveAnalyticsService $predictiveService;
    private FeatureExtractor $featureExtractor;

    public function __construct(PredictiveAnalyticsService $predictiveService, FeatureExtractor $featureExtractor)
    {
        $this->predictiveService = $predictiveService;
        $this->featureExtractor = $featureExtractor;
    }

    /**
     * Store a new prediction
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'patient_id' => 'required|integer|exists:users,id',
                'appointment_id' => 'required|integer|exists:appointments,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $patientId = $request->input('patient_id');
            $appointmentId = $request->input('appointment_id');

            // Retrieve patient and appointment
            $patient = User::find($patientId);
            $appointment = Appointment::with('doctor.user')->find($appointmentId);

            if (!$patient) {
                return response()->json([
                    'success' => false,
                    'message' => 'Patient not found'
                ], 404);
            }

            if (!$appointment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Appointment not found'
                ], 404);
            }

            // Ensure appointment belongs to specified patient
            if ((int) $appointment->patient_id !== (int) $patient->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Appointment does not belong to the specified patient.'
                ], 422);
            }

            // Enforce RBAC and tenant ownership BEFORE running predictions
            $actor = $request->user();
            $effectiveDoctor = $actor?->getEffectiveDoctor();
            $isAuthorized = $actor && (
                $actor->isAdmin()
                || ($actor->isHospitalAdmin() && $actor->hospital_id && (int) $appointment->doctor?->user?->hospital_id === (int) $actor->hospital_id)
                || ($effectiveDoctor && (int) $appointment->doctor_id === (int) $effectiveDoctor->id)
            );

            if (!$isAuthorized) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to patient appointment.'
                ], 403);
            }

            // Predict risks
            $predictions = $this->predictiveService->predictRisks($patient, $appointment);
            $features = $this->featureExtractor->extractFeatures($patient, $appointment);

            // Create and save PatientRiskScore with provenance
            $riskScore = new PatientRiskScore();
            $riskScore->patient_id = $patientId;
            $riskScore->appointment_id = $appointmentId;
            $riskScore->no_show_risk = $predictions['no_show_risk'];
            $riskScore->hospitalization_risk = $predictions['hospitalization_risk'];
            $riskScore->prediction_method = $predictions['prediction_method'] ?? 'rule_based';
            $riskScore->confidence = $predictions['confidence'] ?? 0.60;
            $riskScore->model_version = $predictions['model_version'] ?? \App\Services\PredictiveAnalyticsService::MODEL_VERSION;
            $riskScore->feature_snapshot = array_combine($this->featureExtractor->getFeatureNames(), $features);
            $riskScore->save();

            return response()->json([
                'success' => true,
                'data' => [
                    'patient_id' => $patientId,
                    'appointment_id' => $appointmentId,
                    'no_show_risk' => $predictions['no_show_risk'],
                    'hospitalization_risk' => $predictions['hospitalization_risk'],
                    'prediction_method' => $riskScore->prediction_method,
                    'confidence' => $riskScore->confidence,
                    'model_version' => $riskScore->model_version,
                ]
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Prediction failed', [
                'patient_id' => $request->input('patient_id'),
                'appointment_id' => $request->input('appointment_id'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Prediction failed'
            ], 500);
        }
    }

}
