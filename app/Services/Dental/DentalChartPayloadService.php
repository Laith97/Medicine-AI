<?php

namespace App\Services\Dental;

use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalPatientMedia;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothFinding;
use App\Models\Dental\DentalToothRecord;
use App\Models\Hospital;
use App\Models\User;
use App\Support\DentalClinicContext;

class DentalChartPayloadService
{
    public function __construct(protected DentalTreatmentPlanService $planService) {}

    public function buildChartPayload(
        Hospital $clinic,
        User $patient,
        DentalClinicContext $context,
        ?User $actingUser = null
    ): array {
        $locale = app()->getLocale();
        $clinic->seedDefaultDentalProcedures();

        $chart = $this->planService->getOrCreateChart($clinic, $patient, $actingUser?->id);
        $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $context->resolveDoctorForUser($actingUser));
        $plan = $this->planService->recalculatePlanTotals($plan);

        $procedures = DentalProcedure::forClinic($clinic)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (DentalProcedure $p) => [
                'id' => $p->id,
                'name_en' => $p->name_en,
                'name_ar' => $p->name_ar,
                'name' => $p->localizedName($locale),
                'category' => $p->category,
                'default_price' => (float) $p->default_price,
                'color_code' => $p->color_code,
            ])->values()->all();

        $records = DentalToothRecord::with('procedure')
            ->forClinic($clinic)
            ->where('dental_chart_id', $chart->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (DentalToothRecord $r) => $this->formatRecord($r, $locale))
            ->values()->all();

        $findings = DentalToothFinding::forClinic($clinic)
            ->where('dental_chart_id', $chart->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (DentalToothFinding $f) => $this->formatFinding($f))
            ->values()->all();

        $scans3d = DentalPatientMedia::forClinic($clinic)
            ->where('patient_id', $patient->id)
            ->where('media_type', 'scan_3d')
            ->orderByDesc('id')
            ->get()
            ->map(function (DentalPatientMedia $m) {
                $ext = strtolower(pathinfo($m->file_path, PATHINFO_EXTENSION));
                $format = in_array($ext, ['stl', 'ply', 'obj'], true) ? $ext : 'stl';

                return [
                    'id' => $m->id,
                    'title' => $m->title ?: ('3D Scan #'.$m->id),
                    'format' => $format,
                    'url' => $m->url,
                    'taken_at' => $m->taken_at?->toDateString(),
                    'notes' => $m->notes,
                ];
            })->values()->all();

        $installments = DentalInstallment::forClinic($clinic)
            ->where('treatment_plan_id', $plan->id)
            ->orderBy('installment_number')
            ->get();

        $paidTotal = round((float) $installments->sum('paid_amount'), 2);
        $allergies = $patient->patientData?->allergies ?? [];

        return [
            'locale' => $locale,
            'currency' => $clinic->currency ?: 'USD',
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'date_of_birth' => $patient->date_of_birth?->toDateString(),
                'age' => $patient->date_of_birth?->age,
                'allergies' => is_array($allergies) ? array_values($allergies) : [],
            ],
            'chart' => [
                'id' => $chart->id,
                'dentition_type' => $chart->dentition_type ?: 'adult',
                'notes' => $chart->notes,
            ],
            'plan' => [
                'id' => $plan->id,
                'title' => $plan->title,
                'status' => $plan->status,
                'total_amount' => (float) $plan->total_amount,
                'discount_amount' => (float) $plan->discount_amount,
                'net_amount' => (float) $plan->net_amount,
            ],
            'installments_summary' => [
                'count' => $installments->count(),
                'paid_total' => $paidTotal,
                'remaining_total' => max(0.0, round((float) $plan->net_amount - $paidTotal, 2)),
            ],
            'procedures' => $procedures,
            'records' => $records,
            'findings' => $findings,
            'finding_types' => DentalToothFinding::FINDING_TYPES,
            'scans_3d' => $scans3d,
            'shades' => DentalToothRecord::SHADES,
            'surfaces' => DentalToothRecord::SURFACES,
            'endpoints' => [
                'state' => route('dental.api.chart.state', $patient),
                'storeRecord' => route('dental.api.tooth-records.store', $patient),
                'updateRecordBase' => url('/dental/api/tooth-records'),
                'storeFinding' => route('dental.api.tooth-findings.store', $patient),
                'deleteFindingBase' => url('/dental/api/tooth-findings'),
                'chartSettings' => route('dental.api.chart.settings', $patient),
                'syncInstallments' => route('dental.api.treatment-plan.sync-installments', $patient),
                'voiceParse' => route('dental.api.voice-chart.parse', $patient),
                'voiceApply' => route('dental.api.voice-chart.apply', $patient),
                'labOrderStore' => route('dental.api.lab-orders.store', $patient),
                'printTreatmentPlan' => route('dental.chart.print-plan', $patient),
                'patientProfileUrl' => route('dental.patients.show', $patient),
                'financeUrl' => route('dental.finance.index'),
                'settingsUrl' => route('dental.procedures.index'),
            ],
        ];
    }

    public function formatRecord(DentalToothRecord $record, ?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        return [
            'id' => $record->id,
            'tooth_number' => (int) $record->tooth_number,
            'surface' => $record->surface,
            'procedure_id' => $record->procedure_id,
            'procedure_name' => $record->procedure?->localizedName($locale) ?? ($record->procedure_name_snapshot ?: 'Procedure'),
            'procedure_category' => $record->procedure?->category,
            'color_code' => $record->procedure?->color_code ?? '#0ea5e9',
            'status' => $record->status,
            'price' => (float) $record->price,
            'shade' => $record->shade,
            'notes' => $record->notes,
            'created_at' => $record->created_at?->toDateString(),
        ];
    }

    public function formatFinding(DentalToothFinding $finding): array
    {
        return [
            'id' => $finding->id,
            'tooth_number' => (int) $finding->tooth_number,
            'finding_type' => $finding->finding_type,
            'surface' => $finding->surface,
            'notes' => $finding->notes,
            'created_at' => $finding->created_at?->toDateString(),
        ];
    }
}
