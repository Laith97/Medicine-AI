<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use App\Models\ClinicalIndicator;
use App\Models\ClinicalAlert;
use App\Models\ClinicalAlertRule;
use App\Models\PatientMonitoringSession;
use App\Jobs\ProcessClinicalDataJob;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use App\Models\EarlyWarningScore;
use App\Models\MonitoringDevice;
use App\Models\AuditLog;
use App\Services\ClinicalDecisionSupportService;
use App\Services\PredictiveRiskEngine;

class ClinicalMonitoringController extends Controller
{
    /**
     * Register or assign a monitoring device to a patient
     */
    public function registerDevice(Request $request): JsonResponse
    {
        $request->validate([
            'device_id' => 'required|string|max:255',
            'device_type' => 'required|string|max:255',
            'model' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'patient_id' => 'nullable|exists:users,id',
        ]);

        if (!Auth::user()->hasAnyRole(['admin', 'doctor', 'hospital_admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($request->filled('patient_id') && !$this->canAccessPatient(Auth::user(), (int) $request->patient_id)) {
            return response()->json(['error' => 'Unauthorized access to patient'], 403);
        }

        $device = MonitoringDevice::updateOrCreate(
            ['device_id' => $request->device_id],
            [
                'device_type' => $request->device_type,
                'model' => $request->model,
                'manufacturer' => $request->manufacturer,
                'status' => 'online',
                'current_patient_id' => $request->patient_id,
                'last_sync_at' => now(),
                'configuration' => $request->input('configuration', []),
            ]
        );

        AuditLog::log('device_registered', Auth::id(), $request->patient_id, Auth::id(), [
            'device_id' => $device->device_id,
            'device_type' => $device->device_type,
        ]);

        return response()->json(['message' => 'Device registered', 'device' => $device], 201);
    }

    /**
     * Receive vital signs for a patient
     */
    public function receiveVitals(Request $request, $patientId): JsonResponse
    {
        try {
            $request->validate([
                'vitals' => 'required|array',
                'vitals.*.name' => 'required|string',
                'vitals.*.value' => 'required',
                'vitals.*.unit' => 'nullable|string',
                'device_id' => 'nullable|exists:clinical_monitoring_devices,id',
            ]);

            $patient = User::findOrFail($patientId);
            
            // Authorization check (e.g., device or authorized staff)
            // For now, allowing authenticated users with appropriate roles
            if (!Auth::user()->hasAnyRole(['admin', 'doctor', 'nurse', 'device', 'hospital_admin'])) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if (!$this->canAccessPatient(Auth::user(), (int) $patientId)) {
                return response()->json(['error' => 'Unauthorized access to patient'], 403);
            }

            $session = PatientMonitoringSession::where('patient_id', $patientId)->active()->first();

            foreach ($request->vitals as $vital) {
                ClinicalIndicator::create([
                    'patient_id' => $patientId,
                    'session_id' => $session?->id,
                    'device_id' => $request->device_id,
                    'type' => 'vital_sign',
                    'name' => $vital['name'],
                    'value' => $vital['value'],
                    'unit' => $vital['unit'],
                    'measured_at' => now(),
                ]);
            }

            // Push to Redis Stream for high-throughput processing
            app(\App\Services\ClinicalDataStreamService::class)->pushToStream([
                'patient_id' => $patientId,
                'type' => 'vitals_update',
                'timestamp' => now()->toIso8601String(),
            ]);

            // Also dispatch job as fallback or for intensive processing
            ProcessClinicalDataJob::dispatch($patient);

            AuditLog::log('vitals_received', Auth::id(), (int) $patientId, Auth::id(), [
                'count' => count($request->vitals),
                'device_id' => $request->device_id,
            ]);

            return response()->json(['message' => 'Vitals received and processing started']);
        } catch (\Exception $e) {
            Log::error("Error receiving vitals for patient {$patientId}: " . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Receive lab results
     */
    public function receiveLabs(Request $request, $patientId): JsonResponse
    {
        try {
            $request->validate([
                'labs' => 'required|array',
                'labs.*.name' => 'required|string',
                'labs.*.value' => 'required',
                'labs.*.unit' => 'nullable|string',
            ]);

            if (!Auth::user()->hasAnyRole(['admin', 'doctor', 'nurse', 'lab_tech', 'hospital_admin'])) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if (!$this->canAccessPatient(Auth::user(), (int) $patientId)) {
                return response()->json(['error' => 'Unauthorized access to patient'], 403);
            }

            foreach ($request->labs as $lab) {
                ClinicalIndicator::create([
                    'patient_id' => $patientId,
                    'type' => 'lab_result',
                    'name' => $lab['name'],
                    'value' => $lab['value'],
                    'unit' => $lab['unit'],
                    'measured_at' => now(),
                ]);
            }

            ProcessClinicalDataJob::dispatch(User::findOrFail($patientId));

            AuditLog::log('labs_received', Auth::id(), (int) $patientId, Auth::id(), [
                'count' => count($request->labs),
            ]);

            return response()->json(['message' => 'Labs received and processing started']);
        } catch (\Exception $e) {
            Log::error("Error receiving labs for patient {$patientId}: " . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Receive clinical notes
     */
    public function receiveNotes(Request $request, $patientId): JsonResponse
    {
        try {
            $request->validate([
                'note' => 'required|string',
            ]);

            if (!Auth::user()->hasAnyRole(['admin', 'doctor', 'nurse', 'hospital_admin'])) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if (!$this->canAccessPatient(Auth::user(), (int) $patientId)) {
                return response()->json(['error' => 'Unauthorized access to patient'], 403);
            }

            ClinicalIndicator::create([
                'patient_id' => $patientId,
                'type' => 'clinical_note',
                'name' => 'note',
                'value' => $request->note,
                'measured_at' => now(),
            ]);

            ProcessClinicalDataJob::dispatch(User::findOrFail($patientId));

            AuditLog::log('clinical_note_received', Auth::id(), (int) $patientId, Auth::id(), []);

            return response()->json(['message' => 'Note received and processing started']);
        } catch (\Exception $e) {
            Log::error("Error receiving notes for patient {$patientId}: " . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Get active alerts for the user
     */
    public function getAlerts(Request $request): JsonResponse
    {
        $actor = Auth::user();
        if (!$actor->hasAnyRole(['admin', 'doctor', 'nurse', 'hospital_admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $query = ClinicalAlert::with('patient', 'rule')
            ->whereIn('status', ['triggered', 'escalated']);

        if (!$actor->isAdmin()) {
            $patientIds = $this->accessiblePatientIds($actor);
            $query->whereIn('patient_id', $patientIds);
        }

        $alerts = $query->orderBy('triggered_at', 'desc')->limit(200)->get();

        return response()->json($alerts);
    }

    /**
     * Acknowledge an alert
     */
    public function acknowledgeAlert(Request $request, $id): JsonResponse
    {
        if (!Auth::user()->hasAnyRole(['admin', 'doctor', 'nurse', 'hospital_admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $alert = ClinicalAlert::findOrFail($id);
            if (!$this->canAccessPatient(Auth::user(), (int) $alert->patient_id)) {
                return response()->json(['error' => 'Unauthorized access to alert'], 403);
            }

            $alert->update([
                'status' => 'acknowledged',
                'acknowledged_at' => now(),
                'acknowledged_by' => Auth::id(),
            ]);

            return response()->json(['message' => 'Alert acknowledged']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Alert not found'], 404);
        } catch (\Exception $e) {
            Log::error("Error acknowledging alert {$id}: " . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Escalate an alert
     */
    public function escalateAlert(Request $request, $id): JsonResponse
    {
        if (!Auth::user()->hasAnyRole(['admin', 'doctor', 'nurse', 'hospital_admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $alert = ClinicalAlert::findOrFail($id);
            if (!$this->canAccessPatient(Auth::user(), (int) $alert->patient_id)) {
                return response()->json(['error' => 'Unauthorized access to alert'], 403);
            }

            $alert->update([
                'status' => 'escalated',
            ]);

            // Logic for escalation (e.g., notifying senior staff) could go here

            return response()->json(['message' => 'Alert escalated']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Alert not found'], 404);
        } catch (\Exception $e) {
            Log::error("Error escalating alert {$id}: " . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Get alert rules
     */
    public function getRules(): JsonResponse
    {
        if (!Auth::user()->hasAnyRole(['admin', 'hospital_admin', 'doctor'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json(\Illuminate\Support\Facades\Cache::remember('clinical_alert_rules:all', 300, fn () => ClinicalAlertRule::all()));
    }

    /**
     * Update alert rule
     */
    public function updateRule(Request $request, $id): JsonResponse
    {
        if (!Auth::user()->hasAnyRole(['admin', 'hospital_admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'severity' => 'sometimes|string|in:low,medium,high,critical',
            'threshold_min' => 'nullable|numeric',
            'threshold_max' => 'nullable|numeric',
            'notification_channels' => 'sometimes|array',
            'notification_channels.*' => 'string|in:email,sms,push,database,broadcast',
            'is_active' => 'sometimes|boolean',
        ]);

        try {
            $rule = ClinicalAlertRule::findOrFail($id);
            $rule->update($validated);

            return response()->json(['message' => 'Rule updated', 'rule' => $rule->fresh()]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Rule not found'], 404);
        } catch (\Exception $e) {
            Log::error("Error updating rule {$id}: " . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Get historical scores for a patient
     */
    public function getHistoricalScores($patientId): JsonResponse
    {
        if (!Auth::user()->hasAnyRole(['admin', 'doctor', 'nurse', 'hospital_admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if (!$this->canAccessPatient(Auth::user(), (int) $patientId)) {
            return response()->json(['error' => 'Unauthorized access to patient'], 403);
        }

        try {
            $scores = EarlyWarningScore::where('patient_id', $patientId)
                ->orderBy('calculated_at', 'asc')
                ->take(50)
                ->get();

            return response()->json($scores);
        } catch (\Exception $e) {
            Log::error("Error fetching historical scores for patient {$patientId}: " . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Get latest AI insights for a patient
     */
    public function getLatestInsights($patientId): JsonResponse
    {
        if (!Auth::user()->hasAnyRole(['admin', 'doctor', 'nurse', 'hospital_admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if (!$this->canAccessPatient(Auth::user(), (int) $patientId)) {
            return response()->json(['error' => 'Unauthorized access to patient'], 403);
        }

        try {
            $patient = User::findOrFail($patientId);
            
            // Fetch latest scores to generate fresh insights
            $news2 = EarlyWarningScore::where('patient_id', $patientId)->where('algorithm_type', 'news2')->latest('calculated_at')->first();
            $qsofa = EarlyWarningScore::where('patient_id', $patientId)->where('algorithm_type', 'sepsis')->latest('calculated_at')->first();
            $aki = EarlyWarningScore::where('patient_id', $patientId)->where('algorithm_type', 'aki')->latest('calculated_at')->first();
            
            $predictiveRiskEngine = app(PredictiveRiskEngine::class);
            $news2Trend = $predictiveRiskEngine->predictTrend($patient, 'news2_score');
            $rapidDeterioration = $predictiveRiskEngine->detectRapidDeterioration($patient);

            $cdsService = app(ClinicalDecisionSupportService::class);
            $insights = $cdsService->generateClinicalInsights($patient, [
                'news2' => $news2 ? ['score' => $news2->score, 'risk_level' => $news2->risk_level] : null,
                'qsofa' => $qsofa ? ['score' => $qsofa->score, 'risk_level' => $qsofa->risk_level] : null,
                'aki' => $aki ? ['score' => $aki->score, 'risk_level' => $aki->risk_level] : null,
                'trend' => $news2Trend,
                'rapid_deterioration' => $rapidDeterioration
            ]);

            return response()->json($insights);
        } catch (\Exception $e) {
            Log::error("Error generating insights for patient {$patientId}: " . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Show the clinical monitoring dashboard view
     */
    public function dashboard(Request $request)
    {
        $patientId = $request->query('patient_id');
        $appointmentId = $request->query('appointment_id');

        if ($patientId && !$this->canAccessPatient($request->user(), (int) $patientId)) {
            abort(403, 'Unauthorized access to patient monitoring.');
        }

        if ($patientId && !$appointmentId) {
            $query = Appointment::where('patient_id', $patientId);
            $effectiveDoctor = $request->user()?->getEffectiveDoctor();
            if ($effectiveDoctor) {
                $query->where('doctor_id', $effectiveDoctor->id);
            }
            $appointmentId = $query->latest('appointment_date')->value('id');
        }

        return view('clinical.monitoring', compact('patientId', 'appointmentId'));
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
                || Appointment::where('patient_id', $patientId)
                    ->whereHas('doctor.user', fn ($q) => $q->where('hospital_id', $hospitalId))
                    ->exists();
        }

        $effectiveDoctor = $actor->getEffectiveDoctor();
        $effectiveDoctorUserId = $actor->getEffectiveDoctorUser()?->id ?? $actor->id;

        if ($effectiveDoctor || $actor->isDoctor()) {
            return (int) $patient->primary_doctor_id === (int) $effectiveDoctorUserId
                || ($effectiveDoctor && Appointment::where('patient_id', $patientId)->where('doctor_id', $effectiveDoctor->id)->exists())
                || \App\Models\Diagnosis::where('patient_id', $patientId)->where('doctor_id', $effectiveDoctorUserId)->exists();
        }

        return false;
    }

    private function accessiblePatientIds(User $actor)
    {
        if ($actor->isHospitalAdmin() && $actor->hospital_id) {
            $hospitalId = (int) $actor->hospital_id;
            $fromAppointments = Appointment::whereHas('doctor.user', fn ($q) => $q->where('hospital_id', $hospitalId))
                ->pluck('patient_id');
            return User::where('role', 'patient')
                ->where(function ($q) use ($hospitalId, $fromAppointments) {
                    $q->where('hospital_id', $hospitalId)
                      ->orWhereHas('primaryDoctor', fn ($dq) => $dq->where('hospital_id', $hospitalId))
                      ->orWhereIn('id', $fromAppointments);
                })
                ->pluck('id');
        }

        $effectiveDoctor = $actor->getEffectiveDoctor();
        $effectiveDoctorUserId = $actor->getEffectiveDoctorUser()?->id ?? $actor->id;

        if ($effectiveDoctor || $actor->isDoctor()) {
            $ids = User::where('primary_doctor_id', $effectiveDoctorUserId)->pluck('id');
            if ($effectiveDoctor) {
                $ids = $ids->merge(Appointment::where('doctor_id', $effectiveDoctor->id)->pluck('patient_id'));
            }
            $ids = $ids->merge(\App\Models\Diagnosis::where('doctor_id', $effectiveDoctorUserId)->pluck('patient_id'));
            return $ids->filter()->unique()->values();
        }

        return collect();
    }
}
