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
     * @return array<string, mixed>
     */
    public function summary(Hospital $clinic, CarbonInterface $from, CarbonInterface $to): array
    {
        $paymentRevenue = (float) DentalInstallmentPayment::forClinic($clinic)
            ->where('paid_at', '>=', $from)
            ->where('paid_at', '<', $to)
            ->sum('amount');

        $legacyRevenue = (float) DentalInstallment::forClinic($clinic)
            ->whereDoesntHave('payments')
            ->where('paid_at', '>=', $from)
            ->where('paid_at', '<', $to)
            ->sum('paid_amount');

        $revenue = round($paymentRevenue + $legacyRevenue, 2);

        $outstanding = round((float) DentalInstallment::forClinic($clinic)
            ->where('status', '!=', 'paid')
            ->get(['total_amount', 'paid_amount'])
            ->sum(fn ($installment) => (float) $installment->total_amount - (float) $installment->paid_amount), 2);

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

        $totalAppointments = array_sum($appointmentCounts);
        $noShowRate = $totalAppointments > 0
            ? round($appointmentCounts['no_show'] / $totalAppointments * 100, 1)
            : 0.0;

        $newPatients = $context->clinicPatientsQuery()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->count();

        $procedureRows = DentalToothRecord::forClinic($clinic)
            ->where('status', 'completed')
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->whereNotNull('procedure_id')
            ->selectRaw('procedure_id, count(*) as aggregate_count, sum(price) as aggregate_revenue')
            ->groupBy('procedure_id')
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
