<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalLabOrderStatus;
use App\Enums\Dental\DentalToothStatus;
use App\Http\Controllers\Controller;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothFinding;
use App\Models\Dental\DentalToothRecord;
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

    public function index(DentalClinicContext $context)
    {
        $patients = $context->clinicPatientsQuery()
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get();

        return view('dental.chart.index', compact('patients'));
    }

    public function show(User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $initialState = $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user());
        $patients = $context->clinicPatientsQuery()->orderBy('name')->limit(100)->get(['id', 'name', 'phone']);

        return view('dental.chart.show', compact('patient', 'initialState', 'patients'));
    }

    public function chartState(User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        return response()->json(
            $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user())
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
            'price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $clinic = $context->clinic;
        $procedure = DentalProcedure::forClinic($clinic)->findOrFail($validated['procedure_id']);
        $doctor = $context->resolveDoctorForUser(Auth::user());
        $chart = $this->planService->getOrCreateChart($clinic, $patient, Auth::id());
        $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $doctor);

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
            'price' => array_key_exists('price', $validated) && $validated['price'] !== null ? round((float) $validated['price'], 2) : (float) $procedure->default_price,
            'shade' => ! empty($validated['shade']) ? strtoupper($validated['shade']) : null,
            'notes' => $validated['notes'] ?? null,
            'completed_at' => $validated['status'] === DentalToothStatus::Completed->value ? now() : null,
        ]);

        $this->planService->reconcileLedgerForPlan($plan);

        return response()->json([
            'success' => true,
            'record' => $this->payloadService->formatRecord($record->fresh('procedure')),
            'state' => $this->payloadService->buildChartPayload($clinic, $patient, $context, Auth::user()),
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
            $this->planService->reconcileLedgerForPlan($record->treatmentPlan);
        }

        return response()->json([
            'success' => true,
            'state' => $this->payloadService->buildChartPayload($context->clinic, $record->patient, $context, Auth::user()),
        ]);
    }

    public function destroyToothRecord(DentalToothRecord $record, DentalClinicContext $context): JsonResponse
    {
        $this->authorize('delete', $record);

        $plan = $record->treatmentPlan;
        $patient = $record->patient;
        $record->delete();

        if ($plan) {
            $this->planService->reconcileLedgerForPlan($plan);
        }

        return response()->json([
            'success' => true,
            'state' => $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user()),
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

    public function printTreatmentPlan(User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $payload = $this->payloadService->buildChartPayload($context->clinic, $patient, $context, Auth::user());

        return view('dental.chart.print-plan', [
            'clinic' => $context->clinic,
            'patient' => $patient,
            'payload' => $payload,
            'locale' => app()->getLocale(),
        ]);
    }

    public function updateChartSettings(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'dentition_type' => ['sometimes', 'in:adult,deciduous'],
            'discount_amount' => ['sometimes', 'numeric', 'min:0'],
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

        if (isset($validated['discount_amount'])) {
            $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $context->resolveDoctorForUser(Auth::user()));
            $plan->discount_amount = round((float) $validated['discount_amount'], 2);
            $plan->save();
            $this->planService->reconcileLedgerForPlan($plan);
        }

        return response()->json([
            'success' => true,
            'state' => $this->payloadService->buildChartPayload($clinic, $patient, $context, Auth::user()),
        ]);
    }

    public function syncInstallments(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'installment_count' => ['required', 'integer', 'min:1', 'max:12'],
            'first_due_date' => ['nullable', 'date'],
        ]);

        $clinic = $context->clinic;
        $doctor = $context->resolveDoctorForUser(Auth::user());
        $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $doctor);
        $installments = $this->planService->syncInstallments(
            $plan,
            (int) $validated['installment_count'],
            ! empty($validated['first_due_date']) ? Carbon::parse($validated['first_due_date']) : now()
        );

        return response()->json([
            'success' => true,
            'installments' => $installments->values(),
            'state' => $this->payloadService->buildChartPayload($clinic, $patient, $context, Auth::user()),
        ]);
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
