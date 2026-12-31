<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalConsentForm;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\User;
use App\Support\DentalClinicContext;
use App\Support\DentalConsentTemplates;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DentalConsentController extends Controller
{
    public function index(User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $consents = DentalConsentForm::with(['doctor.user', 'treatmentPlan'])
            ->forClinic($context->clinic)
            ->where('patient_id', $patient->id)
            ->orderByDesc('id')
            ->get();

        $plans = DentalTreatmentPlan::forClinic($context->clinic)
            ->where('patient_id', $patient->id)
            ->orderByDesc('id')
            ->get();

        $templates = DentalConsentTemplates::all(app()->getLocale());

        return view('dental.consents.index', compact('patient', 'consents', 'plans', 'templates'));
    }

    public function store(Request $request, User $patient, DentalClinicContext $context): RedirectResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'template_key' => ['required', Rule::in(DentalConsentTemplates::KEYS)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'treatment_plan_id' => ['nullable', 'integer'],
            'locale' => ['nullable', Rule::in(['en', 'ar'])],
        ]);

        $planId = null;
        if (! empty($validated['treatment_plan_id'])) {
            $plan = DentalTreatmentPlan::forClinic($context->clinic)
                ->where('patient_id', $patient->id)
                ->findOrFail((int) $validated['treatment_plan_id']);
            $planId = $plan->id;
        }

        $consent = DentalConsentForm::create([
            'hospital_id' => $context->clinicId(),
            'patient_id' => $patient->id,
            'doctor_id' => $context->resolveDoctorForUser($request->user())?->id,
            'treatment_plan_id' => $planId,
            'template_key' => $validated['template_key'],
            'title' => $validated['title'],
            'body' => $validated['body'],
            'locale' => $validated['locale'] ?? app()->getLocale(),
            'status' => DentalConsentForm::STATUS_PENDING,
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('dental.consents.show', $consent)
            ->with('dental_success', __('dental.consents.saved'));
    }

    public function show(DentalConsentForm $consent, DentalClinicContext $context)
    {
        $this->authorize('view', $consent);
        $consent->load(['patient', 'doctor.user', 'treatmentPlan']);

        return view('dental.consents.show', [
            'consent' => $consent,
            'clinic' => $context->clinic,
        ]);
    }

    public function sign(Request $request, DentalConsentForm $consent, DentalClinicContext $context): RedirectResponse
    {
        $this->authorize('update', $consent);

        if ($consent->status !== DentalConsentForm::STATUS_PENDING) {
            return back()->with('dental_error', __('dental.consents.already_finalized'));
        }

        $validated = $request->validate([
            'signer_name' => ['required', 'string', 'max:255'],
            'signer_relationship' => ['required', Rule::in(DentalConsentForm::RELATIONSHIPS)],
            'signature_data' => [
                'required',
                'string',
                'max:600000',
                'regex:/^data:image\/png;base64,[A-Za-z0-9+\/=]+$/',
            ],
        ]);

        $consent->forceFill([
            'status' => DentalConsentForm::STATUS_SIGNED,
            'signer_name' => trim($validated['signer_name']),
            'signer_relationship' => $validated['signer_relationship'],
            'signature_data' => $validated['signature_data'],
            'signed_at' => now(),
            'signed_ip' => $request->ip(),
        ])->save();

        return redirect()
            ->route('dental.consents.show', $consent)
            ->with('dental_success', __('dental.consents.signed_success'));
    }

    public function pdf(DentalConsentForm $consent, DentalClinicContext $context)
    {
        $this->authorize('view', $consent);
        $consent->load(['patient', 'doctor.user', 'treatmentPlan']);

        $pdf = Pdf::loadView('dental.pdf.consent', [
            'consent' => $consent,
            'clinic' => $context->clinic,
            'locale' => $consent->locale ?: app()->getLocale(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('consent-'.$consent->id.'.pdf');
    }

    public function revoke(DentalConsentForm $consent, DentalClinicContext $context): RedirectResponse
    {
        $this->authorize('update', $consent);

        $consent->forceFill([
            'status' => DentalConsentForm::STATUS_REVOKED,
        ])->save();

        return redirect()
            ->route('dental.consents.show', $consent)
            ->with('dental_success', __('dental.consents.revoked_success'));
    }
}
