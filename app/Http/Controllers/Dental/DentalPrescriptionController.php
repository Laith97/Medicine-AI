<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalMedicalHistory;
use App\Models\Dental\DentalRxTemplate;
use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\PatientData;
use App\Models\Prescription;
use App\Models\User;
use App\Services\DrugInteractionService;
use App\Support\DentalClinicContext;
use App\Support\DentalPermissions;
use App\Support\DentalRxTemplates;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

        $rxTemplates = DentalRxTemplates::all(app()->getLocale());
        $customTemplates = DentalRxTemplate::forClinic($context->clinic)
            ->where('is_active', true)
            ->latest('id')
            ->get();

        return view('dental.prescriptions.index', [
            'prescriptions' => $prescriptions,
            'diagnoses' => $diagnoses,
            'patients' => $patients,
            'actingDoctor' => $context->resolveDoctorForUser($request->user()),
            'doctorsById' => $context->clinicDoctors()->keyBy('id'),
            'rxTemplates' => $rxTemplates,
            'customTemplates' => $customTemplates,
        ]);
    }

    public function store(Request $request, DentalClinicContext $context): RedirectResponse
    {
        abort_unless(DentalPermissions::canPrescribe($request->user()), 403);

        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();
        $doctorUserId = $this->actingDoctorUserId($context, $request->user());
        abort_if(! $doctorUserId, 403, 'No clinic doctor profile available.');

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', Rule::in($patientIds)],
            'template_key' => ['nullable', Rule::in(DentalRxTemplates::KEYS)],
            'medication_name' => ['required_without_all:items,template_key', 'nullable', 'string', 'max:255'],
            'dosage' => ['required_without_all:items,template_key', 'nullable', 'string', 'max:255'],
            'frequency' => ['required_without_all:items,template_key', 'nullable', 'string', 'max:255'],
            'duration' => ['required_without_all:items,template_key', 'nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'refills' => ['nullable', 'integer', 'min:0', 'max:20'],
            'route' => ['nullable', 'string', 'max:60'],
            'form' => ['nullable', 'string', 'max:60'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'indication' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array', 'min:1', 'max:20'],
            'items.*.medication_name' => ['required', 'string', 'max:255'],
            'items.*.dosage' => ['required', 'string', 'max:255'],
            'items.*.frequency' => ['required', 'string', 'max:255'],
            'items.*.duration' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.refills' => ['nullable', 'integer', 'min:0', 'max:20'],
            'items.*.route' => ['nullable', 'string', 'max:60'],
            'items.*.form' => ['nullable', 'string', 'max:60'],
            'items.*.instructions' => ['nullable', 'string', 'max:2000'],
            'items.*.indication' => ['nullable', 'string', 'max:255'],
            'save_as_template_name' => ['nullable', 'string', 'max:120'],
            'save_as_template_category' => ['nullable', 'string', 'max:60'],
        ]);

        $rows = [];
        if (! empty($validated['items'])) {
            $rows = $validated['items'];
        } elseif (! empty($validated['template_key'])) {
            $tpl = DentalRxTemplates::find($validated['template_key'], app()->getLocale());
            if (! $tpl) {
                throw ValidationException::withMessages(['template_key' => 'Invalid prescription template.']);
            }
            $rows = $tpl['items'];
        } else {
            $rows[] = [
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
            ];
        }

        $forceRequested = $request->boolean('force_prescription');

        $result = DB::transaction(function () use ($validated, $doctorUserId, $forceRequested, $rows, $context, $request) {
            // Serialize validation + insert per patient so concurrent prescriptions
            // cannot both validate against an empty active-medication set.
            User::whereKey($validated['patient_id'])->lockForUpdate()->firstOrFail();

            $validatedRows = [];
            $blockedResult = null;

            foreach ($rows as $row) {
                $prescription = new Prescription([
                    'appointment_id' => null,
                    'doctor_id' => $doctorUserId,
                    'patient_id' => $validated['patient_id'],
                    'medication_name' => $row['medication_name'],
                    'dosage' => $row['dosage'],
                    'frequency' => $row['frequency'],
                    'duration' => $row['duration'],
                    'quantity' => $row['quantity'] ?? null,
                    'refills' => $row['refills'] ?? 0,
                    'route' => $row['route'] ?? null,
                    'form' => $row['form'] ?? null,
                    'instructions' => $row['instructions'] ?? null,
                    'indication' => $row['indication'] ?? null,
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
                    $blockedResult = $blockedResult ?? $validation;
                    continue;
                }

                $validatedRows[] = $prescription;
            }

            if ($blockedResult !== null) {
                return ['blocked' => true, 'validation' => $blockedResult];
            }

            foreach ($validatedRows as $prescription) {
                $prescription->save();
            }

            if (! empty($validated['save_as_template_name'])) {
                DentalRxTemplate::create([
                    'hospital_id' => $context->clinicId(),
                    'name' => trim($validated['save_as_template_name']),
                    'category' => ! empty($validated['save_as_template_category']) ? trim($validated['save_as_template_category']) : null,
                    'items' => $rows,
                    'is_active' => true,
                    'created_by' => $request->user()?->id,
                ]);
            }

            return ['blocked' => false, 'validation' => $validatedRows[0]->drug_interaction_warnings ?? []];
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

    public function storeTemplate(Request $request, DentalClinicContext $context): RedirectResponse
    {
        abort_unless(DentalPermissions::canPrescribe($request->user()), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.medication_name' => ['required', 'string', 'max:255'],
            'items.*.dosage' => ['required', 'string', 'max:255'],
            'items.*.frequency' => ['required', 'string', 'max:255'],
            'items.*.duration' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.refills' => ['nullable', 'integer', 'min:0', 'max:20'],
            'items.*.route' => ['nullable', 'string', 'max:60'],
            'items.*.form' => ['nullable', 'string', 'max:60'],
            'items.*.instructions' => ['nullable', 'string', 'max:2000'],
            'items.*.indication' => ['nullable', 'string', 'max:255'],
        ]);

        DentalRxTemplate::create([
            'hospital_id' => $context->clinicId(),
            'name' => trim($validated['name']),
            'category' => ! empty($validated['category']) ? trim($validated['category']) : null,
            'items' => array_values($validated['items']),
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('dental_success', __('dental.prescriptions.template_saved'));
    }

    public function destroyTemplate(DentalRxTemplate $template, DentalClinicContext $context): RedirectResponse
    {
        abort_unless(DentalPermissions::canPrescribe(auth()->user()), 403);
        $this->authorize('delete', $template);

        $template->delete();

        return back()->with('dental_success', __('dental.prescriptions.template_deleted'));
    }

    public function print(Request $request, Prescription $prescription, DentalClinicContext $context)
    {
        $this->ensureClinicPrescription($prescription, $context);
        $prescription->load(['patient', 'doctor']);

        $doctorProfile = Doctor::with('specialty')->where('user_id', $prescription->doctor_id)->first();
        $patientData = PatientData::where('assigned_patient_id', $prescription->patient_id)->latest('id')->first();
        $medicalHistory = DentalMedicalHistory::forClinic($context->clinic)
            ->where('patient_id', $prescription->patient_id)
            ->first();

        if ($request->boolean('bundle') && $prescription->created_at) {
            $prescriptions = Prescription::query()
                ->where('patient_id', $prescription->patient_id)
                ->where('doctor_id', $prescription->doctor_id)
                ->whereDate('created_at', $prescription->created_at->toDateString())
                ->orderBy('id')
                ->get();
        } else {
            $prescriptions = collect([$prescription]);
        }

        $pdf = Pdf::loadView('dental.pdf.prescription', [
            'clinic' => $context->clinic,
            'prescription' => $prescription,
            'prescriptions' => $prescriptions,
            'patient' => $prescription->patient,
            'patientData' => $patientData,
            'medicalHistory' => $medicalHistory,
            'doctorUser' => $prescription->doctor,
            'doctorProfile' => $doctorProfile,
            'locale' => app()->getLocale(),
        ])->setPaper('a5', 'portrait');

        return $pdf->stream('rx-'.$prescription->id.'.pdf');
    }

    public function destroy(Request $request, Prescription $prescription, DentalClinicContext $context): RedirectResponse
    {
        abort_unless(DentalPermissions::canPrescribe($request->user()), 403);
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
        return $context->resolveDoctorForUser($user)?->user_id
            ?? ($context->clinicDoctorUserIds()[0] ?? null);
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
