<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalInsuranceClaimStatus;
use App\Http\Controllers\Controller;
use App\Models\Dental\DentalInsuranceClaim;
use App\Models\Dental\DentalPayerPlan;
use App\Models\Dental\DentalTreatmentPlan;
use App\Support\DentalClinicContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DentalInsuranceClaimController extends Controller
{
    public function index(Request $request, DentalClinicContext $context)
    {
        $clinic = $context->clinic;
        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));
        $patientQuery = trim((string) $request->query('patient_q', ''));
        $planPatientId = $request->filled('plan_patient_id') ? (int) $request->query('plan_patient_id') : null;

        $claims = DentalInsuranceClaim::with(['patient', 'doctor.user', 'treatmentPlan', 'payerPlan'])
            ->forClinic($clinic)
            ->when($statusFilter !== 'all' && in_array($statusFilter, DentalInsuranceClaim::STATUSES, true), fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('claim_number', 'like', "%{$search}%")
                        ->orWhere('payer_name', 'like', "%{$search}%")
                        ->orWhere('policy_number', 'like', "%{$search}%")
                        ->orWhere('pre_auth_number', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'claims_page')
            ->withQueryString();

        $base = DentalInsuranceClaim::forClinic($clinic);
        $kpis = [
            'billed' => round((float) (clone $base)->sum('billed_amount'), 2),
            'covered' => round((float) (clone $base)->whereIn('status', [
                DentalInsuranceClaimStatus::Approved->value,
                DentalInsuranceClaimStatus::PartiallyPaid->value,
                DentalInsuranceClaimStatus::Paid->value,
            ])->sum('covered_amount'), 2),
            'pending' => (clone $base)->whereIn('status', [
                DentalInsuranceClaimStatus::Draft->value,
                DentalInsuranceClaimStatus::Submitted->value,
            ])->count(),
            'denied' => (clone $base)->where('status', DentalInsuranceClaimStatus::Denied->value)->count(),
        ];

        $patients = $context->clinicPatientsQuery()
            ->when($patientQuery !== '', function ($q) use ($patientQuery) {
                $q->where(function ($sub) use ($patientQuery) {
                    $sub->where('name', 'like', "%{$patientQuery}%")
                        ->orWhere('phone', 'like', "%{$patientQuery}%");
                });
            })
            ->orderBy('name')
            ->paginate(25, ['id', 'name', 'phone'], 'patients_page')
            ->withQueryString();

        $plans = DentalTreatmentPlan::with('patient')
            ->forClinic($clinic)
            ->when($planPatientId !== null, fn ($q) => $q->where('patient_id', $planPatientId))
            ->orderByDesc('id')
            ->paginate(25, ['id', 'patient_id', 'title', 'option_label', 'net_amount'], 'plans_page')
            ->withQueryString();

        $payerPlans = DentalPayerPlan::forClinic($clinic)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('dental.claims.index', compact(
            'claims',
            'kpis',
            'patients',
            'plans',
            'payerPlans',
            'statusFilter',
            'search',
            'patientQuery',
            'planPatientId'
        ));
    }

    public function storePayerPlan(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'payer_code' => ['nullable', 'string', 'max:40'],
            'default_coverage_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'annual_max_limit' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $name = trim($validated['name']);
        $exists = DentalPayerPlan::forClinic($context->clinic)->where('name', $name)->exists();
        if ($exists) {
            return back()->withInput()->withErrors(['name' => __('dental.claims.payer_plan_duplicate')]);
        }

        DentalPayerPlan::create([
            'hospital_id' => $context->clinicId(),
            'name' => $name,
            'payer_code' => ! empty($validated['payer_code']) ? strtoupper(trim($validated['payer_code'])) : null,
            'default_coverage_pct' => round((float) $validated['default_coverage_pct'], 2),
            'annual_max_limit' => array_key_exists('annual_max_limit', $validated) && $validated['annual_max_limit'] !== null
                ? round((float) $validated['annual_max_limit'], 2)
                : null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('dental_success', __('dental.claims.payer_plan_saved'));
    }

    public function destroyPayerPlan(DentalPayerPlan $payerPlan): RedirectResponse
    {
        $this->authorize('delete', $payerPlan);

        if ($payerPlan->claims()->exists()) {
            $payerPlan->update(['is_active' => false]);

            return back()->with('dental_success', __('dental.claims.payer_plan_deactivated'));
        }

        $payerPlan->delete();

        return back()->with('dental_success', __('dental.settings.deleted'));
    }

    public function store(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();
        $payerPlanIds = DentalPayerPlan::forClinic($context->clinic)->where('is_active', true)->pluck('id')->all();

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', Rule::in($patientIds)],
            'treatment_plan_id' => ['nullable', 'integer'],
            'payer_plan_id' => ['nullable', 'integer', Rule::in($payerPlanIds)],
            'payer_name' => ['required_without:payer_plan_id', 'nullable', 'string', 'max:160'],
            'policy_number' => ['required', 'string', 'max:80'],
            'member_id' => ['nullable', 'string', 'max:80'],
            'pre_auth_number' => ['nullable', 'string', 'max:64'],
            'pre_auth_status' => ['nullable', Rule::in(DentalInsuranceClaim::PRE_AUTH_STATUSES)],
            'pre_auth_notes' => ['nullable', 'string', 'max:1000'],
            'covered_amount' => ['nullable', 'numeric', 'min:0'],
            'coverage_limit' => ['nullable', 'numeric', 'min:0'],
            'coinsurance_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*.tooth_number' => ['nullable', 'integer'],
            'items.*.cdt_code' => ['nullable', 'string', 'max:16'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.fee' => ['required_with:items', 'numeric', 'min:0'],
        ]);

        $payerPlan = null;
        if (! empty($validated['payer_plan_id'])) {
            $payerPlan = DentalPayerPlan::forClinic($context->clinic)->findOrFail((int) $validated['payer_plan_id']);
        }

        $plan = null;
        if (! empty($validated['treatment_plan_id'])) {
            $plan = DentalTreatmentPlan::with('toothRecords.procedure')
                ->forClinic($context->clinic)
                ->where('patient_id', (int) $validated['patient_id'])
                ->findOrFail((int) $validated['treatment_plan_id']);
        }

        $items = [];
        if (! empty($validated['items'])) {
            foreach ($validated['items'] as $row) {
                $items[] = [
                    'tooth_number' => isset($row['tooth_number']) ? (int) $row['tooth_number'] : null,
                    'cdt_code' => ! empty($row['cdt_code']) ? strtoupper(trim($row['cdt_code'])) : null,
                    'description' => trim($row['description']),
                    'fee' => round((float) $row['fee'], 2),
                ];
            }
        } elseif ($plan) {
            foreach ($plan->toothRecords as $rec) {
                $items[] = [
                    'tooth_number' => (int) $rec->tooth_number,
                    'cdt_code' => $rec->procedure?->cdt_code,
                    'description' => $rec->procedure?->localizedName() ?? ($rec->procedure_name_snapshot ?: __('dental.common.treatment_fallback')),
                    'fee' => round((float) $rec->price, 2),
                ];
            }
        }

        $billedAmount = round(collect($items)->sum(fn (array $i): float => (float) $i['fee']), 2);
        if ($billedAmount <= 0 && $plan) {
            $billedAmount = round((float) $plan->net_amount, 2);
        }

        $coverageLimit = array_key_exists('coverage_limit', $validated) && $validated['coverage_limit'] !== null
            ? round((float) $validated['coverage_limit'], 2)
            : ($payerPlan?->annual_max_limit !== null ? round((float) $payerPlan->annual_max_limit, 2) : null);
        $coinsurancePct = array_key_exists('coinsurance_pct', $validated) && $validated['coinsurance_pct'] !== null
            ? round((float) $validated['coinsurance_pct'], 2)
            : ($payerPlan ? round(100 - (float) $payerPlan->default_coverage_pct, 2) : null);

        if (array_key_exists('covered_amount', $validated) && $validated['covered_amount'] !== null) {
            $covered = round(max(0.0, (float) $validated['covered_amount']), 2);
        } elseif ($payerPlan || $coinsurancePct !== null) {
            $coverageRate = 100 - (float) ($coinsurancePct ?? 0);
            $covered = round(max(0.0, $billedAmount * ($coverageRate / 100)), 2);
        } else {
            $covered = 0.0;
        }

        if ($coverageLimit !== null) {
            $covered = min($covered, $coverageLimit);
        }
        $covered = round(min($billedAmount, $covered), 2);
        $patientPortion = max(0.0, round($billedAmount - $covered, 2));

        $preAuthStatus = $validated['pre_auth_status'] ?? 'not_required';
        $payerName = trim((string) ($validated['payer_name'] ?? '')) ?: (string) ($payerPlan?->name ?? '');

        DentalInsuranceClaim::create([
            'hospital_id' => $context->clinicId(),
            'patient_id' => (int) $validated['patient_id'],
            'doctor_id' => $context->resolveDoctorForUser($request->user())?->id,
            'treatment_plan_id' => $plan?->id,
            'claim_number' => sprintf('CLM-%d-%s-%s', $context->clinicId(), now()->format('Ymd'), strtoupper(Str::random(5))),
            'payer_name' => $payerName,
            'payer_plan_id' => $payerPlan?->id,
            'policy_number' => trim($validated['policy_number']),
            'member_id' => $validated['member_id'] ?? null,
            'pre_auth_number' => ! empty($validated['pre_auth_number']) ? trim($validated['pre_auth_number']) : null,
            'pre_auth_status' => $preAuthStatus,
            'pre_auth_requested_at' => $preAuthStatus !== 'not_required' ? now() : null,
            'pre_auth_approved_at' => $preAuthStatus === 'approved' ? now() : null,
            'pre_auth_notes' => $validated['pre_auth_notes'] ?? null,
            'items' => $items,
            'billed_amount' => $billedAmount,
            'covered_amount' => $covered,
            'coverage_limit' => $coverageLimit,
            'coinsurance_pct' => $coinsurancePct,
            'patient_portion' => $patientPortion,
            'status' => DentalInsuranceClaimStatus::Draft->value,
            'notes' => $validated['notes'] ?? null,
            'created_by' => Auth::id(),
        ]);

        return back()->with('dental_success', __('dental.claims.saved'));
    }

    public function updatePreAuth(Request $request, DentalInsuranceClaim $claim): RedirectResponse
    {
        $this->authorize('update', $claim);

        $validated = $request->validate([
            'pre_auth_status' => ['required', Rule::in(DentalInsuranceClaim::PRE_AUTH_STATUSES)],
            'pre_auth_number' => ['nullable', 'string', 'max:64'],
            'pre_auth_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = $validated['pre_auth_status'];
        $updates = [
            'pre_auth_status' => $status,
            'pre_auth_number' => ! empty($validated['pre_auth_number']) ? trim($validated['pre_auth_number']) : $claim->pre_auth_number,
            'pre_auth_notes' => $validated['pre_auth_notes'] ?? $claim->pre_auth_notes,
        ];

        if ($status !== 'not_required' && ! $claim->pre_auth_requested_at) {
            $updates['pre_auth_requested_at'] = now();
        }
        $updates['pre_auth_approved_at'] = $status === 'approved' ? ($claim->pre_auth_approved_at ?? now()) : null;

        $claim->forceFill($updates)->save();

        return back()->with('dental_success', __('dental.claims.pre_auth_saved'));
    }

    public function updateStatus(Request $request, DentalInsuranceClaim $claim): RedirectResponse
    {
        $this->authorize('update', $claim);

        $validated = $request->validate([
            'status' => ['required', Rule::in(DentalInsuranceClaim::STATUSES)],
            'covered_amount' => ['nullable', 'numeric', 'min:0'],
            'denial_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $covered = array_key_exists('covered_amount', $validated) && $validated['covered_amount'] !== null
            ? round(min((float) $claim->billed_amount, max(0.0, (float) $validated['covered_amount'])), 2)
            : (float) $claim->covered_amount;

        if ($claim->coverage_limit !== null && $validated['status'] !== DentalInsuranceClaimStatus::Denied->value) {
            $covered = min($covered, (float) $claim->coverage_limit);
        }

        if ($validated['status'] === DentalInsuranceClaimStatus::Denied->value) {
            $covered = 0.0;
        }

        $updates = [
            'status' => $validated['status'],
            'covered_amount' => $covered,
            'patient_portion' => max(0.0, round((float) $claim->billed_amount - $covered, 2)),
            'denial_reason' => $validated['status'] === DentalInsuranceClaimStatus::Denied->value ? ($validated['denial_reason'] ?? $claim->denial_reason) : null,
        ];

        if ($validated['status'] === DentalInsuranceClaimStatus::Submitted->value && ! $claim->submitted_at) {
            $updates['submitted_at'] = now();
        }
        if (in_array($validated['status'], [
            DentalInsuranceClaimStatus::Approved->value,
            DentalInsuranceClaimStatus::PartiallyPaid->value,
            DentalInsuranceClaimStatus::Paid->value,
            DentalInsuranceClaimStatus::Denied->value,
        ], true)) {
            $updates['resolved_at'] = now();
        }

        $claim->forceFill($updates)->save();

        return back()->with('dental_success', __('dental.settings.saved'));
    }

    public function pdf(DentalInsuranceClaim $claim, DentalClinicContext $context)
    {
        $this->authorize('view', $claim);
        $claim->load(['patient', 'doctor.user', 'payerPlan']);

        $pdf = Pdf::loadView('dental.pdf.insurance-claim', [
            'clinic' => $context->clinic,
            'claim' => $claim,
            'locale' => app()->getLocale(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('claim-'.$claim->claim_number.'.pdf');
    }

    public function destroy(DentalInsuranceClaim $claim): RedirectResponse
    {
        $this->authorize('delete', $claim);

        if ($claim->status !== DentalInsuranceClaimStatus::Draft->value) {
            return back()->with('dental_error', __('dental.claims.cannot_delete_non_draft'));
        }

        $claim->delete();

        return back()->with('dental_success', __('dental.settings.deleted'));
    }
}
