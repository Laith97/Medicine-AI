<?php

namespace App\Http\Controllers;

use App\Services\HEPAnalyticsService;
use App\Services\HEPDataExportService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class HEPAnalyticsController extends Controller
{
    protected $analyticsService;
    protected $exportService;

    public function __construct(HEPAnalyticsService $analyticsService, HEPDataExportService $exportService)
    {
        $this->analyticsService = $analyticsService;
        $this->exportService = $exportService;
    }

    /**
     * Get clinical effectiveness analytics
     */
    public function getClinicalEffectiveness(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', User::class);

        $request->validate([
            'hospital_id' => 'nullable|integer|exists:hospitals,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $hospitalId = $this->resolveAuthorizedHospitalId($request, $request->input('hospital_id'));

        try {
            $analytics = $this->analyticsService->getClinicalEffectivenessAnalytics(
                $hospitalId,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'success' => true,
                'data' => $analytics
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get clinical effectiveness analytics', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve clinical effectiveness analytics'
            ], 500);
        }
    }

    /**
     * Get patient adherence patterns
     */
    public function getAdherencePatterns(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', User::class);

        $request->validate([
            'patient_id' => 'nullable|integer|exists:users,id',
            'hospital_id' => 'nullable|integer|exists:hospitals,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $hospitalId = $this->resolveAuthorizedHospitalId($request, $request->input('hospital_id'));

        if ($request->filled('patient_id') && !$this->canAccessPatient($request->user(), (int) $request->patient_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to patient analytics.'
            ], 403);
        }

        try {
            $patterns = $this->analyticsService->getAdherencePatterns(
                $request->patient_id,
                $hospitalId,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'success' => true,
                'data' => $patterns
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get adherence patterns', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve adherence patterns'
            ], 500);
        }
    }

    /**
     * Get clinician metrics
     */
    public function getClinicianMetrics(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', User::class);

        $request->validate([
            'hospital_id' => 'nullable|integer|exists:hospitals,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $hospitalId = $this->resolveAuthorizedHospitalId($request, $request->input('hospital_id'));

        try {
            $metrics = $this->analyticsService->getClinicianMetrics(
                $hospitalId,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'success' => true,
                'data' => $metrics
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get clinician metrics', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve clinician metrics'
            ], 500);
        }
    }

    /**
     * Export data for research
     */
    public function exportForResearch(Request $request)
    {
        $this->authorize('exportAnalytics', User::class);

        $request->validate([
            'format' => 'required|in:csv,json,xml',
            'anonymize' => 'boolean',
            'filters' => 'array',
            'filters.hospital_id' => 'nullable|integer|exists:hospitals,id',
            'filters.diagnosis_id' => 'nullable|integer|exists:diagnoses,id',
            'filters.date_from' => 'nullable|date',
            'filters.date_to' => 'nullable|date|after_or_equal:filters.date_from',
            'filters.status' => 'nullable|in:active,completed,paused',
        ]);

        $filters = $request->filters ?? [];
        $filters['hospital_id'] = $this->resolveAuthorizedHospitalId($request, $filters['hospital_id'] ?? null);

        // Validate export request
        $format = $request->input('format');
        $errors = $this->exportService->validateExportRequest($filters, $format);
        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $errors
            ], 422);
        }

        try {
            $export = $this->exportService->exportForResearch(
                auth()->user(),
                $filters,
                $format,
                $request->anonymize ?? true
            );

            Log::info('HEP research data exported', [
                'user_id' => auth()->id(),
                'format' => $format,
                'anonymized' => $request->anonymize ?? true,
                'records' => $export['records']
            ]);

            return response()->json([
                'success' => true,
                'data' => $export
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to export research data', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to export research data'
            ], 500);
        }
    }

    /**
     * Export data for insurance
     */
    public function exportForInsurance(Request $request, int $patientId)
    {
        $this->authorize('exportPatientData', User::class);

        if (!$this->canAccessPatient($request->user(), $patientId)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to patient data.'
            ], 403);
        }

        $request->validate([
            'format' => 'required|in:csv,json,xml',
        ]);

        try {
            $format = $request->input('format');
            $export = $this->exportService->exportForInsurance(
                auth()->user(),
                $patientId,
                $format
            );

            Log::info('HEP insurance data exported', [
                'user_id' => auth()->id(),
                'patient_id' => $patientId,
                'format' => $format,
                'records' => $export['records']
            ]);

            return response()->json([
                'success' => true,
                'data' => $export
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to export insurance data', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'patient_id' => $patientId
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to export insurance data'
            ], 500);
        }
    }

    /**
     * Get available export formats
     */
    public function getExportFormats(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'formats' => HEPDataExportService::getAvailableFormats()
            ]
        ]);
    }

    /**
     * Clear analytics cache
     */
    public function clearCache(): JsonResponse
    {
        $this->authorize('manageAnalytics', User::class);

        try {
            $this->analyticsService->clearCache();

            return response()->json([
                'success' => true,
                'message' => 'Analytics cache cleared successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to clear analytics cache', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to clear analytics cache'
            ], 500);
        }
    }

    /**
     * Get analytics dashboard data
     */
    public function getDashboardData(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', User::class);

        $request->validate([
            'hospital_id' => 'nullable|integer|exists:hospitals,id',
            'period' => 'nullable|in:7d,30d,90d,1y',
        ]);

        $period = $request->period ?? '30d';
        $endDate = now();
        $startDate = match($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            '1y' => now()->subYear(),
        };

        $hospitalId = $this->resolveAuthorizedHospitalId($request, $request->input('hospital_id'));

        try {
            $clinical = $this->analyticsService->getClinicalEffectivenessAnalytics(
                $hospitalId,
                $startDate->toDateString(),
                $endDate->toDateString()
            );

            $adherence = $this->analyticsService->getAdherencePatterns(
                null,
                $hospitalId,
                $startDate->toDateString(),
                $endDate->toDateString()
            );

            $clinician = $this->analyticsService->getClinicianMetrics(
                $hospitalId,
                $startDate->toDateString(),
                $endDate->toDateString()
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => $period,
                    'clinical_effectiveness' => $clinical,
                    'adherence_patterns' => $adherence,
                    'clinician_metrics' => $clinician,
                    'generated_at' => now()->toISOString()
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get dashboard data', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve dashboard data'
            ], 500);
        }
    }

    private function resolveAuthorizedHospitalId(Request $request, $requestedHospitalId): ?int
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return $requestedHospitalId !== null ? (int) $requestedHospitalId : null;
        }

        if ($requestedHospitalId !== null && (int) $requestedHospitalId !== (int) $user->hospital_id) {
            abort(403, 'Unauthorized hospital scope.');
        }

        return $user->hospital_id ? (int) $user->hospital_id : null;
    }

    private function canAccessPatient(User $actor, int $patientId): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        $patient = User::find($patientId);
        if (!$patient) {
            return false;
        }

        if ($actor->isHospitalAdmin() && $actor->hospital_id) {
            $hospitalId = (int) $actor->hospital_id;
            return (int) $patient->hospital_id === $hospitalId
                || (int) $patient->primaryDoctor?->hospital_id === $hospitalId
                || \App\Models\Appointment::where('patient_id', $patientId)
                    ->whereHas('doctor.user', fn ($q) => $q->where('hospital_id', $hospitalId))
                    ->exists();
        }

        $effectiveDoctor = $actor->getEffectiveDoctor();
        $effectiveDoctorUserId = $actor->getEffectiveDoctorUser()?->id ?? $actor->id;

        if ($effectiveDoctor || $actor->isDoctor()) {
            return (int) $patient->primary_doctor_id === (int) $effectiveDoctorUserId
                || ($effectiveDoctor && \App\Models\Appointment::where('patient_id', $patientId)->where('doctor_id', $effectiveDoctor->id)->exists())
                || \App\Models\Diagnosis::where('patient_id', $patientId)->where('doctor_id', $effectiveDoctorUserId)->exists()
                || ($effectiveDoctor && \App\Models\HepProgram::where('patient_id', $patientId)->where('doctor_id', $effectiveDoctor->id)->exists());
        }

        return false;
    }
}
