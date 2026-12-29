<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Diagnosis;
use App\Models\PatientData;
use App\Models\TreatmentOptimizationRecommendation;
use App\Models\User;
use App\Services\TreatmentOptimizationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TreatmentOptimizationController extends Controller
{
    private TreatmentOptimizationService $optimizationService;

    public function __construct(TreatmentOptimizationService $optimizationService)
    {
        $this->optimizationService = $optimizationService;
    }

    /**
     * Ensure the authenticated user is an admin or the doctor (or sub-user) owning the appointment.
     */
    private function authorizeAppointmentAccess(Request $request, Appointment $appointment): void
    {
        $user = $request->user();

        if (!$user) {
            abort(401);
        }

        if ($user->isAdmin()) {
            return;
        }

        $effectiveDoctor = $user->getEffectiveDoctor();
        if (!$effectiveDoctor || (int) $appointment->doctor_id !== (int) $effectiveDoctor->id) {
            abort(403, 'Unauthorized to access treatment optimization for this appointment.');
        }
    }

    /**
     * Get recommendations for a patient and appointment
     */
    public function index(Request $request, $patientId, $appointmentId)
    {
        $appointment = Appointment::findOrFail($appointmentId);
        if ((int) $appointment->patient_id !== (int) $patientId) {
            abort(404, 'Appointment does not belong to the specified patient.');
        }
        $this->authorizeAppointmentAccess($request, $appointment);

        $recommendations = TreatmentOptimizationRecommendation::where('patient_id', $patientId)
            ->where('appointment_id', $appointmentId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($recommendations);
    }

    /**
     * Generate new treatment optimization recommendations
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:users,id',
            'appointment_id' => 'required|exists:appointments,id',
            'conditions' => 'nullable|array',
            'conditions.*' => 'string|max:255',
            'demographics' => 'nullable|array',
        ]);

        $appointment = Appointment::findOrFail($validated['appointment_id']);
        if ((int) $appointment->patient_id !== (int) $validated['patient_id']) {
            return response()->json(['error' => 'Appointment does not belong to the specified patient.'], 422);
        }
        $this->authorizeAppointmentAccess($request, $appointment);

        $patient = User::findOrFail($validated['patient_id']);

        $conditions = array_values(array_filter(array_map('trim', $validated['conditions'] ?? [])));
        if (empty($conditions)) {
            $conditions = Diagnosis::where('patient_id', $patient->id)
                ->latest()
                ->limit(10)
                ->pluck('diagnosis_text')
                ->filter()
                ->map(fn ($text) => trim((string) $text))
                ->filter()
                ->values()
                ->all();
        }

        if (empty($conditions)) {
            $latestData = PatientData::where('assigned_patient_id', $patient->id)->latest()->first();
            if ($latestData) {
                $fallback = [];
                if (!empty($latestData->past_medical_history)) {
                    $fallback[] = (string) $latestData->past_medical_history;
                }
                if (is_array($latestData->symptoms)) {
                    $fallback = array_merge($fallback, array_filter($latestData->symptoms, 'is_string'));
                } elseif (is_string($latestData->symptoms) && trim($latestData->symptoms) !== '') {
                    $fallback[] = trim($latestData->symptoms);
                }
                $conditions = array_values(array_filter(array_map('trim', $fallback)));
            }
        }

        if (empty($conditions)) {
            return response()->json([
                'error' => 'No clinical conditions recorded for this patient',
                'message' => 'No clinical conditions recorded for this patient',
            ], 422);
        }

        $demographics = $validated['demographics'] ?? [];
        if (empty($demographics)) {
            $age = null;
            if (!empty($patient->date_of_birth)) {
                $age = Carbon::parse($patient->date_of_birth)->age;
            } elseif (!empty($patient->age)) {
                $age = (int) $patient->age;
            }

            $demographics = array_filter([
                'age' => $age,
                'gender' => $patient->gender ?? null,
            ], fn ($v) => $v !== null && $v !== '');
        }

        $recommendation = $this->optimizationService->generateTreatmentOptimization(
            $patient->id,
            $appointment->id,
            $conditions,
            $demographics
        );

        return response()->json($recommendation, 201);
    }

    /**
     * Validate and implement a recommendation
     */
    public function validateRecommendation(Request $request, $id)
    {
        $recommendation = TreatmentOptimizationRecommendation::with('appointment')->findOrFail($id);
        if (!$recommendation->appointment) {
            abort(404, 'Associated appointment not found.');
        }
        $this->authorizeAppointmentAccess($request, $recommendation->appointment);

        $recommendation->update([
            'validated_by_doctor' => true,
            'validated_at' => now(),
            'implemented' => true,
        ]);

        return response()->json([
            'message' => 'Recommendation validated and implemented successfully',
            'recommendation' => $recommendation,
        ]);
    }

    /**
     * Reject a recommendation
     */
    public function rejectRecommendation(Request $request, $id)
    {
        $recommendation = TreatmentOptimizationRecommendation::with('appointment')->findOrFail($id);
        if (!$recommendation->appointment) {
            abort(404, 'Associated appointment not found.');
        }
        $this->authorizeAppointmentAccess($request, $recommendation->appointment);

        $recommendation->update([
            'validated_by_doctor' => false,
            'validated_at' => now(),
            'implemented' => false,
        ]);

        return response()->json([
            'message' => 'Recommendation rejected',
            'recommendation' => $recommendation,
        ]);
    }
}
