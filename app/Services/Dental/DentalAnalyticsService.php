<?php

namespace App\Services\Dental;

use App\Models\Appointment;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Hospital;
use App\Support\DentalClinicContext;
use Carbon\CarbonInterface;

class DentalAnalyticsService
{
    /**
     * Collected revenue for a period [from, to).
     *
     * Revenue is the sum of payment events dated by paid_at plus any positive
     * unattributed legacy paid_amount remainder dated by the installment paid_at.
     */
    public function revenue(Hospital $clinic, CarbonInterface $from, CarbonInterface $to): float
    {
        $paymentRevenue = (float) DentalInstallmentPayment::forClinic($clinic)
            ->where('paid_at', '>=', $from)
            ->where('paid_at', '<', $to)
            ->sum('amount');

        $legacyRevenue = (float) DentalInstallment::forClinic($clinic)
            ->where('paid_amount', '>', 0)
            ->where('paid_at', '>=', $from)
            ->where('paid_at', '<', $to)
            ->withSum('payments as recorded_payments_sum', 'amount')
            ->get(['id', 'paid_amount', 'paid_at'])
            ->sum(function (DentalInstallment $installment): float {
                $recorded = (float) ($installment->recorded_payments_sum ?? 0);

                return max(0.0, round((float) $installment->paid_amount - $recorded, 2));
            });

        return round($paymentRevenue + $legacyRevenue, 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(Hospital $clinic, CarbonInterface $from, CarbonInterface $to): array
    {
        $revenue = $this->revenue($clinic, $from, $to);

        $outstanding = DentalInstallment::outstandingTotal($clinic);

        $treatmentsCompleted = DentalToothRecord::forClinic($clinic)
            ->where('status', 'completed')
            ->where('completed_at', '>=', $from)
            ->where('completed_at', '<', $to)
            ->count();

        $context = new DentalClinicContext($clinic);
        $doctorIds = $context->clinicDoctorIds();

        $statusKeys = ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'no_show'];
        $appointmentCounts = array_fill_keys($statusKeys, 0);

        if (! empty($doctorIds)) {
            $rows = Appointment::query()
                ->whereIn('doctor_id', $doctorIds)
                ->where('appointment_date', '>=', $from)
                ->where('appointment_date', '<', $to)
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');

            foreach ($statusKeys as $status) {
                $appointmentCounts[$status] = (int) ($rows[$status] ?? 0);
            }
        }

        // Eligible historical outcomes only: pending/confirmed are unresolved and
        // cancelled appointments are not expected to attend.
        $eligibleAppointments = $appointmentCounts['checked_in']
            + $appointmentCounts['completed']
            + $appointmentCounts['no_show'];

        $noShowRate = $eligibleAppointments > 0
            ? round($appointmentCounts['no_show'] / $eligibleAppointments * 100, 1)
            : 0.0;

        $newPatients = $context->clinicPatientsQuery()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->count();

        // Top procedures follow the same completed period as treatments_completed
        // and report billed value net of any treatment-plan discount.
        $procedureRows = DentalToothRecord::forClinic($clinic)
            ->leftJoin('dental_treatment_plans as plans', function ($join) {
                $join->on('plans.id', '=', 'dental_tooth_records.treatment_plan_id')
                    ->on('plans.hospital_id', '=', 'dental_tooth_records.hospital_id');
            })
            ->where('dental_tooth_records.status', 'completed')
            ->where('dental_tooth_records.completed_at', '>=', $from)
            ->where('dental_tooth_records.completed_at', '<', $to)
            ->whereNotNull('dental_tooth_records.procedure_id')
            ->selectRaw('dental_tooth_records.procedure_id as procedure_id')
            ->selectRaw('count(*) as aggregate_count')
            ->selectRaw('sum(case when plans.id is not null and plans.total_amount > 0 then dental_tooth_records.price * (plans.net_amount / plans.total_amount) else dental_tooth_records.price end) as aggregate_revenue')
            ->groupBy('dental_tooth_records.procedure_id')
            ->orderByDesc('aggregate_revenue')
            ->limit(5)
            ->get();

        $procedures = DentalProcedure::forClinic($clinic)
            ->whereIn('id', $procedureRows->pluck('procedure_id'))
            ->get()
            ->keyBy('id');

        $topProcedures = $procedureRows->map(function ($row) use ($procedures) {
            $procedure = $procedures->get($row->procedure_id);
            $name = $procedure
                ? $procedure->localizedName()
                : __('dental.common.treatment_fallback');

            return [
                'name' => (string) ($name ?: __('dental.common.treatment_fallback')),
                'count' => (int) $row->aggregate_count,
                'revenue' => round((float) $row->aggregate_revenue, 2),
            ];
        })->values()->all();

        $labOrdersOpen = DentalLabOrder::forClinic($clinic)
            ->where('status', '!=', 'ready')
            ->count();

        return [
            'revenue' => $revenue,
            'outstanding' => $outstanding,
            'treatments_completed' => $treatmentsCompleted,
            'appointment_counts' => $appointmentCounts,
            'no_show_rate' => $noShowRate,
            'new_patients' => $newPatients,
            'top_procedures' => $topProcedures,
            'lab_orders_open' => $labOrdersOpen,
        ];
    }
}
