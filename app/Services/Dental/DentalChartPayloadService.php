<?php

namespace App\Services\Dental;

use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalMedicalHistory;
use App\Models\Dental\DentalPatientMedia;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothFinding;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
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
        ?User $actingUser = null,
        ?int $planId = null
    ): array {
        $locale = app()->getLocale();
        $clinic->seedDefaultDentalProcedures();

        $chart = $this->planService->getOrCreateChart($clinic, $patient, $actingUser?->id);

        $plan = null;
        if ($planId) {
            $plan = DentalTreatmentPlan::forClinic($clinic)
                ->where('patient_id', $patient->id)
                ->find($planId);
        }
        if (! $plan) {
            $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $context->resolveDoctorForUser($actingUser));
        }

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

        $recordModels = DentalToothRecord::with('procedure')
            ->forClinic($clinic)
            ->where('dental_chart_id', $chart->id)
            ->where(function ($q) use ($plan) {
                $q->where('treatment_plan_id', $plan->id)
                    ->orWhereNull('treatment_plan_id');
            })
            ->orderByDesc('id')
            ->get();

        $records = $recordModels
            ->map(fn (DentalToothRecord $r) => $this->formatRecord($r, $locale))
            ->values()->all();

        $phaseTotals = ['1' => 0.0, '2' => 0.0, '3' => 0.0];
        foreach ($recordModels as $rec) {
            $phaseKey = (string) (in_array((int) $rec->phase, [1, 2, 3], true) ? (int) $rec->phase : 1);
            $phaseTotals[$phaseKey] = round($phaseTotals[$phaseKey] + (float) $rec->price, 2);
        }

        $plans = DentalTreatmentPlan::forClinic($clinic)
            ->where('patient_id', $patient->id)
            ->withCount('toothRecords')
            ->orderBy('id')
            ->get()
            ->map(fn (DentalTreatmentPlan $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'option_label' => $p->option_label ?: $p->title,
                'option_group_id' => $p->option_group_id,
                'status' => $p->status,
                'is_accepted' => (bool) $p->is_accepted,
                'total_amount' => (float) $p->total_amount,
                'discount_amount' => (float) $p->discount_amount,
                'tax_amount' => (float) ($p->tax_amount ?? 0),
                'net_amount' => (float) $p->net_amount,
                'items_count' => (int) $p->tooth_records_count,
            ])->values()->all();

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

        $toothMedia = DentalPatientMedia::forClinic($clinic)
            ->where('patient_id', $patient->id)
            ->whereIn('media_type', ['xray', 'intraoral', 'dicom', 'cbct'])
            ->where(function ($q) {
                $q->whereNotNull('tooth_number')
                    ->orWhereIn('media_type', ['dicom', 'cbct']);
            })
            ->with('appointment:id,appointment_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (DentalPatientMedia $m) => [
                'id' => $m->id,
                'tooth_number' => $m->tooth_number ? (int) $m->tooth_number : null,
                'media_type' => $m->media_type,
                'title' => $m->title ?: ($m->media_type.' #'.$m->id),
                'appointment_id' => $m->appointment_id,
                'visit_date' => $m->appointment?->appointment_date?->toDateString(),
                'annotations_count' => is_array($m->annotations) ? count($m->annotations) : 0,
                'annotate_url' => in_array($m->media_type, ['dicom', 'cbct'], true)
                    ? null
                    : route('dental.patients.media.annotate', [$patient, $m]),
                'url' => $m->url,
            ])->values()->all();

        $installments = DentalInstallment::forClinic($clinic)
            ->where('treatment_plan_id', $plan->id)
            ->where('status', '!=', 'voided')
            ->orderBy('installment_number')
            ->get();

        $paidTotal = round((float) $installments->sum('paid_amount'), 2);
        $allergies = $patient->patientData?->allergies ?? [];

        $medicalHistory = DentalMedicalHistory::forClinic($clinic)
            ->where('patient_id', $patient->id)
            ->first();
        $medicalRedFlags = $medicalHistory ? $medicalHistory->activeFlags() : [];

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
                'medical_red_flags' => $medicalRedFlags,
            ],
            'chart' => [
                'id' => $chart->id,
                'dentition_type' => $chart->dentition_type ?: 'adult',
                'notes' => $chart->notes,
            ],
            'plan' => [
                'id' => $plan->id,
                'title' => $plan->title,
                'option_label' => $plan->option_label ?: $plan->title,
                'option_group_id' => $plan->option_group_id,
                'status' => $plan->status,
                'is_accepted' => (bool) $plan->is_accepted,
                'total_amount' => (float) $plan->total_amount,
                'discount_amount' => (float) $plan->discount_amount,
                'tax_amount' => (float) ($plan->tax_amount ?? 0),
                'net_amount' => (float) $plan->net_amount,
            ],
            'plans' => $plans,
            'phase_totals' => $phaseTotals,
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
            'tooth_media' => $toothMedia,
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
                'createPlanOption' => route('dental.api.treatment-plans.store', $patient),
                'acceptPlanBase' => url('/dental/api/treatment-plans'),
                'voiceParse' => route('dental.api.voice-chart.parse', $patient),
                'voiceApply' => route('dental.api.voice-chart.apply', $patient),
                'labOrderStore' => route('dental.api.lab-orders.store', $patient),
                'printTreatmentPlan' => route('dental.chart.print-plan', [$patient, 'plan_id' => $plan->id]),
                'comparePlansUrl' => route('dental.chart.print-plan', [$patient, 'compare' => 1]),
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
            'color_code' => $record->procedure?->color_code ?? '#DE6262',
            'status' => $record->status,
            'phase' => (int) ($record->phase ?: 1),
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
