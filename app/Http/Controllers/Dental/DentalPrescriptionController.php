<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Diagnosis;
use App\Models\Prescription;
use App\Models\User;
use App\Services\DrugInteractionService;
use App\Support\DentalClinicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DentalPrescriptionController extends Controller
{
    public function index(Request $request, DentalClinicContext $context)
    {
        $doctorUserIds = $context->clinicDoctorUserIds();
        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();

        $prescriptions = Prescription::query()
            ->whereIn('doctor_id', $doctorUserIds)
            ->whereIn('patient_id', $patientIds)
            ->with(['patient', 'doctor'])
            ->latest()
            ->paginate(15, ['*'], 'prescriptions_page');

        $diagnoses = Diagnosis::query()
            ->whereIn('doctor_id', $doctorUserIds)
            ->whereIn('patient_id', $patientIds)
            ->with(['patient', 'doctor'])
            ->latest()
            ->paginate(15, ['*'], 'diagnoses_page');

        $patients = $context->clinicPatientsQuery()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('dental.prescriptions.index', [
            'prescriptions' => $prescriptions,
            'diagnoses' => $diagnoses,
            'patients' => $patients,
            'actingDoctor' => $context->resolveDoctorForUser($request->user()),
            'doctorsById' => $context->clinicDoctors()->keyBy('id'),
        ]);
    }

    public function store(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();
        $doctorUserId = $this->actingDoctorUserId($context, $request->user());
        abort_if(! $doctorUserId, 403, 'No clinic doctor profile available.');

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', Rule::in($patientIds)],
            'medication_name' => ['required', 'string', 'max:255'],
            'dosage' => ['required', 'string', 'max:255'],
            'frequency' => ['required', 'string', 'max:255'],
            'duration' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'refills' => ['nullable', 'integer', 'min:0', 'max:20'],
            'route' => ['nullable', 'string', 'max:60'],
            'form' => ['nullable', 'string', 'max:60'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'indication' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $forceRequested = $request->boolean('force_prescription');

        $result = DB::transaction(function () use ($validated, $doctorUserId, $forceRequested) {
            // Serialize validation + insert per patient so concurrent prescriptions
            // cannot both validate against an empty active-medication set.
            User::whereKey($validated['patient_id'])->lockForUpdate()->firstOrFail();

            $prescription = new Prescription([
                'appointment_id' => null,
                'doctor_id' => $doctorUserId,
                'patient_id' => $validated['patient_id'],
                'medication_name' => $validated['medication_name'],
                'dosage' => $validated['dosage'],
                'frequency' => $validated['frequency'],
                'duration' => $validated['duration'],
                'quantity' => $validated['quantity'] ?? null,
                'refills' => $validated['refills'] ?? 0,
                'route' => $validated['route'] ?? null,
                'form' => $validated['form'] ?? null,
                'instructions' => $validated['instructions'] ?? null,
                'indication' => $validated['indication'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'generic_allowed' => true,
                'drug_interaction_severity' => 'low',
                'force_override' => false,
            ]);

            $validationFailed = false;

            try {
                $validation = app(DrugInteractionService::class)->validatePrescription($prescription);
            } catch (\Throwable $e) {
                report($e);
                $validationFailed = true;
                $validation = [
                    'is_safe' => false,
                    'warnings' => [],
                    'errors' => [__('dental.prescriptions.validation_unavailable')],
                    'severity' => 'high',
                    'validation_failed' => true,
                ];
            }

            $isBlocked = ! $validation['is_safe'];

            $prescription->fill([
                'drug_interaction_warnings' => $validation['warnings'],
                'drug_interaction_errors' => $validation['errors'],
                'drug_interaction_severity' => $validation['severity'],
                'drug_interaction_validated_at' => $validationFailed ? null : now(),
                'drug_interaction_status' => $validationFailed
                    ? Prescription::INTERACTION_STATUS_FAILED
                    : Prescription::INTERACTION_STATUS_VALIDATED,
                // Only record an override when validation actually blocked the prescription.
                'force_override' => $isBlocked && $forceRequested,
            ]);

            if ($isBlocked && ! $forceRequested) {
                return ['blocked' => true, 'validation' => $validation];
            }

            $prescription->save();

            return ['blocked' => false, 'validation' => $validation];
        });

        if ($result['blocked']) {
            $errorKey = ($result['validation']['validation_failed'] ?? false)
                ? 'dental.prescriptions.validation_unavailable'
                : 'dental.prescriptions.interaction_blocked';

            return back()
                ->withInput()
                ->withErrors(['medication_name' => __($errorKey)])
                ->with('drug_interaction_result', $result['validation']);
        }

        return back()->with('dental_success', __('dental.prescriptions.saved'));
    }

    public function destroy(Prescription $prescription, DentalClinicContext $context): RedirectResponse
    {
        $this->ensureClinicPrescription($prescription, $context);

        $prescription->delete();

        return back()->with('dental_success', __('dental.prescriptions.deleted'));
    }

    public function storeDiagnosis(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();
        $doctorUserId = $this->actingDoctorUserId($context, $request->user());
        abort_if(! $doctorUserId, 403, 'No clinic doctor profile available.');

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', Rule::in($patientIds)],
            'diagnosis_text' => ['required', 'string', 'max:5000'],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
        ]);

        Diagnosis::create([
            'doctor_id' => $doctorUserId,
            'patient_id' => $validated['patient_id'],
            'diagnosis_text' => $validated['diagnosis_text'],
            'severity' => $validated['severity'],
            'requires_hospitalization' => false,
            'follow_up_count' => 0,
            'patient_notified' => false,
            'patient_reviewed' => false,
        ]);

        return back()->with('dental_success', __('dental.prescriptions.diagnosis_saved'));
    }

    public function destroyDiagnosis(Diagnosis $diagnosis, DentalClinicContext $context): RedirectResponse
    {
        $this->ensureClinicDiagnosis($diagnosis, $context);

        $diagnosis->delete();

        return back()->with('dental_success', __('dental.prescriptions.diagnosis_deleted'));
    }

    private function actingDoctorUserId(DentalClinicContext $context, ?User $user): ?int
    {
        if ($user) {
            $doctor = $user->getEffectiveDoctor();
            if ($doctor && in_array((int) $doctor->id, $context->clinicDoctorIds(), true)) {
                return (int) $doctor->user_id;
            }
        }

        return $context->clinicDoctorUserIds()[0] ?? null;
    }

    private function ensureClinicPrescription(Prescription $prescription, DentalClinicContext $context): void
    {
        abort_unless(in_array((int) $prescription->doctor_id, $context->clinicDoctorUserIds(), true), 403);

        $patient = User::find($prescription->patient_id);
        abort_unless($patient && $context->canAccessPatient($patient), 403);
    }

    private function ensureClinicDiagnosis(Diagnosis $diagnosis, DentalClinicContext $context): void
    {
        abort_unless(in_array((int) $diagnosis->doctor_id, $context->clinicDoctorUserIds(), true), 403);

        $patient = User::find($diagnosis->patient_id);
        abort_unless($patient && $context->canAccessPatient($patient), 403);
    }
}
