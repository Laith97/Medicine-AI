<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalLabOrderStatus;
use App\Enums\Dental\DentalToothStatus;
use App\Http\Controllers\Controller;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothFinding;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\User;
use App\Services\Dental\DentalChartPayloadService;
use App\Services\Dental\DentalTreatmentPlanService;
use App\Support\DentalClinicContext;
use App\Support\WhatsAppLink;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DentalChartController extends Controller
{
    public function __construct(
        protected DentalTreatmentPlanService $planService,
        protected DentalChartPayloadService $payloadService
    ) {}

    public function index(Request $request, DentalClinicContext $context)
    {
        $search = trim((string) $request->get('q', ''));

        $patients = $context->clinicPatientsQuery()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('updated_at')
            ->paginate(24)
            ->withQueryString();

        return view('dental.chart.index', compact('patients', 'search'));
    }

    public function show(Request $request, User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $planId = $request->filled('plan_id') ? (int) $request->query('plan_id') : null;
        $initialState = $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user(), $planId);

        return view('dental.chart.show', compact('patient', 'initialState'));
    }

    public function chartState(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $planId = $request->filled('plan_id') ? (int) $request->query('plan_id') : null;

        return response()->json(
            $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user(), $planId)
        );
    }

    public function storeToothRecord(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'tooth_number' => ['required', 'integer', DentalToothRecord::fdiRule()],
            'procedure_id' => ['required', 'integer'],
            'surface' => ['nullable', 'string', 'max:32'],
            'shade' => ['nullable', 'string', 'max:16'],
            'status' => ['required', Rule::in(DentalToothStatus::values())],
            'phase' => ['nullable', 'integer', 'in:1,2,3'],
            'treatment_plan_id' => ['nullable', 'integer'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $clinic = $context->clinic;
        $procedure = DentalProcedure::forClinic($clinic)->findOrFail($validated['procedure_id']);
        $doctor = $context->resolveDoctorForUser(Auth::user());
        $chart = $this->planService->getOrCreateChart($clinic, $patient, Auth::id());

        $plan = null;
        if (! empty($validated['treatment_plan_id'])) {
            $plan = DentalTreatmentPlan::forClinic($clinic)
                ->where('patient_id', $patient->id)
                ->findOrFail((int) $validated['treatment_plan_id']);
        } else {
            $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $doctor);
        }

        $record = DentalToothRecord::create([
            'hospital_id' => $clinic->id,
            'dental_chart_id' => $chart->id,
            'treatment_plan_id' => $plan->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor?->id,
            'tooth_number' => (int) $validated['tooth_number'],
            'surface' => ! empty($validated['surface']) ? strtoupper($validated['surface']) : null,
            'procedure_id' => $procedure->id,
            'procedure_name_snapshot' => $procedure->localizedName(),
            'status' => $validated['status'],
            'phase' => (int) ($validated['phase'] ?? 1),
            'price' => array_key_exists('price', $validated) && $validated['price'] !== null ? round((float) $validated['price'], 2) : (float) $procedure->default_price,
            'shade' => ! empty($validated['shade']) ? strtoupper($validated['shade']) : null,
            'notes' => $validated['notes'] ?? null,
            'completed_at' => $validated['status'] === DentalToothStatus::Completed->value ? now() : null,
        ]);

        $this->syncPlanLedger($plan);

        return response()->json([
            'success' => true,
            'record' => $this->payloadService->formatRecord($record->fresh('procedure')),
            'state' => $this->payloadService->buildChartPayload($clinic, $patient, $context, Auth::user(), $plan->id),
        ], 201);
    }

    public function updateToothRecord(Request $request, DentalToothRecord $record, DentalClinicContext $context): JsonResponse
    {
        $this->authorize('update', $record);

        $validated = $request->validate([
            'procedure_id' => ['sometimes', 'integer'],
            'surface' => ['nullable', 'string', 'max:32'],
            'shade' => ['nullable', 'string', 'max:16'],
            'status' => ['sometimes', Rule::in(DentalToothStatus::values())],
            'phase' => ['sometimes', 'integer', 'in:1,2,3'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (isset($validated['procedure_id'])) {
            $procedure = DentalProcedure::forClinic($context->clinic)->findOrFail($validated['procedure_id']);
            $record->procedure_id = $procedure->id;
            $record->procedure_name_snapshot = $procedure->localizedName();
        }

        if (array_key_exists('surface', $validated)) {
            $record->surface = $validated['surface'] ? strtoupper($validated['surface']) : null;
        }
        if (array_key_exists('shade', $validated)) {
            $record->shade = $validated['shade'] ? strtoupper($validated['shade']) : null;
        }
        if (isset($validated['phase'])) {
            $record->phase = (int) $validated['phase'];
        }
        if (isset($validated['price'])) {
            $record->price = round((float) $validated['price'], 2);
        }
        if (array_key_exists('notes', $validated)) {
            $record->notes = $validated['notes'];
        }
        if (isset($validated['status'])) {
            $record->status = $validated['status'];
            $record->completed_at = $validated['status'] === DentalToothStatus::Completed->value
                ? ($record->completed_at ?? now())
                : null;
        }

        $record->save();

        if ($record->treatmentPlan) {
            $this->syncPlanLedger($record->treatmentPlan);
        }

        return response()->json([
            'success' => true,
            'state' => $this->payloadService->buildChartPayload($context->clinic, $record->patient, $context, Auth::user(), $record->treatment_plan_id),
        ]);
    }

    public function destroyToothRecord(DentalToothRecord $record, DentalClinicContext $context): JsonResponse
    {
        $this->authorize('delete', $record);

        $plan = $record->treatmentPlan;
        $patient = $record->patient;
        $record->delete();

        if ($plan) {
            $this->syncPlanLedger($plan);
        }

        return response()->json([
            'success' => true,
            'state' => $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user(), $plan?->id),
        ]);
    }

    public function storeToothFinding(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'tooth_number' => ['required', 'integer', DentalToothRecord::fdiRule()],
            'finding_type' => ['required', Rule::in(DentalToothFinding::FINDING_TYPES)],
            'surface' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $clinic = $context->clinic;
        $chart = $this->planService->getOrCreateChart($clinic, $patient, Auth::id());

        $finding = DentalToothFinding::create([
            'hospital_id' => $clinic->id,
            'dental_chart_id' => $chart->id,
            'patient_id' => $patient->id,
            'recorded_by' => Auth::id(),
            'tooth_number' => (int) $validated['tooth_number'],
            'finding_type' => $validated['finding_type'],
            'surface' => ! empty($validated['surface']) ? strtoupper($validated['surface']) : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'finding' => $this->payloadService->formatFinding($finding),
            'state' => $this->payloadService->buildChartPayload($clinic, $patient, $context, Auth::user()),
        ], 201);
    }

    public function destroyToothFinding(DentalToothFinding $finding, DentalClinicContext $context): JsonResponse
    {
        $this->authorize('delete', $finding);

        $patient = $finding->patient;
        $finding->delete();

        return response()->json([
            'success' => true,
            'state' => $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user()),
        ]);
    }

    public function printTreatmentPlan(Request $request, User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $planId = $request->filled('plan_id') ? (int) $request->query('plan_id') : null;
        $compareMode = $request->boolean('compare');
        $payload = $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user(), $planId);

        $allPlans = $compareMode
            ? DentalTreatmentPlan::forClinic($context->clinic)
                ->where('patient_id', $patient->id)
                ->with(['toothRecords.procedure'])
                ->orderBy('id')
                ->get()
            : collect();

        return view('dental.chart.print-plan', [
            'clinic' => $context->clinic,
            'patient' => $patient,
            'payload' => $payload,
            'compareMode' => $compareMode,
            'allPlans' => $allPlans,
            'locale' => app()->getLocale(),
        ]);
    }

    public function storeTreatmentPlanOption(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'option_label' => ['nullable', 'string', 'max:64'],
            'clone_from_plan_id' => ['nullable', 'integer'],
        ]);

        $cloneFrom = null;
        if (! empty($validated['clone_from_plan_id'])) {
            $cloneFrom = DentalTreatmentPlan::forClinic($context->clinic)
                ->where('patient_id', $patient->id)
                ->findOrFail((int) $validated['clone_from_plan_id']);
        }

        $plan = $this->planService->createPlanOption(
            $context->clinic,
            $patient,
            $context->resolveDoctorForUser(Auth::user()),
            $validated['title'],
            $validated['option_label'] ?? null,
            $cloneFrom
        );

        return response()->json([
            'success' => true,
            'plan' => $plan,
            'state' => $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user(), $plan->id),
        ], 201);
    }

    public function acceptTreatmentPlanOption(DentalTreatmentPlan $plan, DentalClinicContext $context): JsonResponse
    {
        $this->authorize('update', $plan);

        $accepted = $this->planService->acceptPlanOption($plan);
        $patient = $accepted->patient;

        return response()->json([
            'success' => true,
            'plan' => $accepted,
            'state' => $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user(), $accepted->id),
        ]);
    }

    public function updateChartSettings(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'dentition_type' => ['sometimes', 'in:adult,deciduous'],
            'discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'plan_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $clinic = $context->clinic;
        $chart = $this->planService->getOrCreateChart($clinic, $patient, Auth::id());
        if (isset($validated['dentition_type'])) {
            $chart->dentition_type = $validated['dentition_type'];
        }
        if (array_key_exists('notes', $validated)) {
            $chart->notes = $validated['notes'];
        }
        $chart->updated_by = Auth::id();
        $chart->save();

        $targetPlanId = isset($validated['plan_id']) ? (int) $validated['plan_id'] : null;

        if (isset($validated['discount_amount'])) {
            if ($targetPlanId) {
                $plan = DentalTreatmentPlan::forClinic($clinic)
                    ->where('patient_id', $patient->id)
                    ->findOrFail($targetPlanId);
            } else {
                $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $context->resolveDoctorForUser(Auth::user()));
            }

            $plan->discount_amount = round((float) $validated['discount_amount'], 2);
            $plan->save();
            $this->syncPlanLedger($plan);
            $targetPlanId = $plan->id;
        }

        return response()->json([
            'success' => true,
            'state' => $this->payloadService->buildChartPayload($clinic, $patient, $context, Auth::user(), $targetPlanId),
        ]);
    }

    public function syncInstallments(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'installment_count' => ['required', 'integer', 'min:1', 'max:12'],
            'first_due_date' => ['nullable', 'date'],
            'plan_id' => ['nullable', 'integer'],
        ]);

        $clinic = $context->clinic;
        $doctor = $context->resolveDoctorForUser(Auth::user());

        if (! empty($validated['plan_id'])) {
            $plan = DentalTreatmentPlan::forClinic($clinic)
                ->where('patient_id', $patient->id)
                ->findOrFail((int) $validated['plan_id']);
        } else {
            $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $doctor);
        }

        if ($plan->status !== 'active') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'plan_id' => __('dental.chart.plan_not_active'),
            ]);
        }

        $installments = $this->planService->syncInstallments(
            $plan,
            (int) $validated['installment_count'],
            ! empty($validated['first_due_date']) ? Carbon::parse($validated['first_due_date']) : now()
        );

        return response()->json([
            'success' => true,
            'installments' => $installments->values(),
            'state' => $this->payloadService->buildChartPayload($clinic, $patient, $context, Auth::user(), $plan->id),
        ]);
    }

    private function syncPlanLedger(DentalTreatmentPlan $plan): void
    {
        if ($plan->status === 'active') {
            $this->planService->reconcileLedgerForPlan($plan);
        } else {
            $this->planService->recalculatePlanTotals($plan);
        }
    }

    public function storeLabOrder(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'tooth_record_id' => ['nullable', 'integer'],
            'tooth_number' => ['nullable', 'integer', DentalToothRecord::fdiRule()],
            'material' => ['required', 'string', 'max:120'],
            'shade' => ['nullable', 'string', 'max:32'],
            'lab_name' => ['required', 'string', 'max:160'],
            'lab_whatsapp' => ['nullable', 'string', 'max:40'],
            'lab_cost' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $clinic = $context->clinic;
        $toothRecordId = null;
        if (! empty($validated['tooth_record_id'])) {
            $rec = DentalToothRecord::forClinic($clinic)->where('patient_id', $patient->id)->findOrFail($validated['tooth_record_id']);
            $toothRecordId = $rec->id;
        }

        $order = DentalLabOrder::create([
            'hospital_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $context->resolveDoctorForUser(Auth::user())?->id,
            'tooth_record_id' => $toothRecordId,
            'tooth_number' => isset($validated['tooth_number']) ? (int) $validated['tooth_number'] : null,
            'material' => $validated['material'],
            'shade' => ! empty($validated['shade']) ? strtoupper($validated['shade']) : null,
            'lab_name' => $validated['lab_name'],
            'lab_whatsapp' => $validated['lab_whatsapp'] ?? null,
            'lab_cost' => round((float) ($validated['lab_cost'] ?? 0), 2),
            'due_date' => $validated['due_date'] ?? now()->addDays(5)->toDateString(),
            'status' => DentalLabOrderStatus::Sent->value,
            'notes' => $validated['notes'] ?? null,
        ]);

        $trackingUrl = $order->tracking_url;
        $whatsappUrl = WhatsAppLink::labOrderShareUrl($order, $clinic, $trackingUrl, app()->getLocale());

        return response()->json([
            'success' => true,
            'lab_order' => [
                'id' => $order->id,
                'public_token' => $order->public_token,
                'tracking_url' => $trackingUrl,
                'whatsapp_url' => $whatsappUrl,
                'status' => $order->status,
            ],
        ], 201);
    }
}
