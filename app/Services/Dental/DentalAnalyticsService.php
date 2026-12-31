<?php

namespace App\Services\Dental;

use App\Models\Appointment;
use App\Models\Dental\DentalExpense;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Support\DentalClinicContext;
use App\Support\DentalPermissions;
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
            ->selectRaw('sum(case when plans.id is not null and plans.total_amount > 0 then dental_tooth_records.price * ((plans.net_amount - COALESCE(plans.tax_amount, 0)) / plans.total_amount) else dental_tooth_records.price end) as aggregate_revenue')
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

        $pnl = $this->profitAndLoss($clinic, $from, $to);
        $expensesTotal = $pnl['expenses'];
        $labCostsTotal = $pnl['lab_costs'];
        $netProfit = $pnl['net_profit'];

        $doctorPerformance = $this->doctorPerformance($clinic, $context, $from, $to);

        return [
            'revenue' => $revenue,
            'outstanding' => $outstanding,
            'expenses_total' => $expensesTotal,
            'lab_costs_total' => $labCostsTotal,
            'net_profit' => $netProfit,
            'treatments_completed' => $treatmentsCompleted,
            'appointment_counts' => $appointmentCounts,
            'no_show_rate' => $noShowRate,
            'new_patients' => $newPatients,
            'top_procedures' => $topProcedures,
            'lab_orders_open' => $labOrdersOpen,
            'doctor_performance' => $doctorPerformance,
        ];
    }

    /**
     * Shared clinic profit & loss calculation for analytics, finance and CSV exports.
     *
     * @return array{revenue: float, lab_costs: float, expenses: float, net_profit: float}
     */
    public function profitAndLoss(Hospital $clinic, CarbonInterface $from, CarbonInterface $to): array
    {
        $revenue = $this->revenue($clinic, $from, $to);
        $labCosts = round((float) DentalLabOrder::forClinic($clinic)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->sum('lab_cost'), 2);
        $expenses = round((float) DentalExpense::forClinic($clinic)
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<', $to->toDateString())
            ->sum('amount'), 2);

        return [
            'revenue' => $revenue,
            'lab_costs' => $labCosts,
            'expenses' => $expenses,
            'net_profit' => round($revenue - $labCosts - $expenses, 2),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function doctorPerformance(
        Hospital $clinic,
        DentalClinicContext $context,
        CarbonInterface $from,
        CarbonInterface $to
    ): array {
        $doctorUserIds = $context->clinicDoctorUserIds();
        if (empty($doctorUserIds)) {
            return [];
        }

        $doctors = Doctor::with('user')
            ->whereIn('user_id', $doctorUserIds)
            ->get();

        if ($doctors->isEmpty()) {
            return [];
        }

        $doctorIds = $doctors->pluck('id')->all();

        $appointmentStats = Appointment::query()
            ->whereIn('doctor_id', $doctorIds)
            ->where('appointment_date', '>=', $from)
            ->where('appointment_date', '<', $to)
            ->selectRaw('doctor_id, count(*) as total_count')
            ->selectRaw("sum(case when status = 'completed' then 1 else 0 end) as completed_count")
            ->selectRaw("sum(case when status = 'no_show' then 1 else 0 end) as no_show_count")
            ->groupBy('doctor_id')
            ->get()
            ->keyBy('doctor_id');

        $productionStats = DentalToothRecord::forClinic($clinic)
            ->leftJoin('dental_treatment_plans as plans', function ($join) {
                $join->on('plans.id', '=', 'dental_tooth_records.treatment_plan_id')
                    ->on('plans.hospital_id', '=', 'dental_tooth_records.hospital_id');
            })
            ->whereIn('dental_tooth_records.doctor_id', $doctorIds)
            ->where('dental_tooth_records.status', 'completed')
            ->where('dental_tooth_records.completed_at', '>=', $from)
            ->where('dental_tooth_records.completed_at', '<', $to)
            ->selectRaw('dental_tooth_records.doctor_id as doctor_id')
            ->selectRaw('count(*) as procedures_completed')
            ->selectRaw('sum(case when plans.id is not null and plans.total_amount > 0 then dental_tooth_records.price * ((plans.net_amount - COALESCE(plans.tax_amount, 0)) / plans.total_amount) else dental_tooth_records.price end) as production_value')
            ->groupBy('dental_tooth_records.doctor_id')
            ->get()
            ->keyBy('doctor_id');

        $collectionStats = DentalInstallmentPayment::forClinic($clinic)
            ->join('dental_installments as inst', function ($join) {
                $join->on('inst.id', '=', 'dental_installment_payments.dental_installment_id')
                    ->on('inst.hospital_id', '=', 'dental_installment_payments.hospital_id');
            })
            ->join('dental_treatment_plans as plans', function ($join) {
                $join->on('plans.id', '=', 'inst.treatment_plan_id')
                    ->on('plans.hospital_id', '=', 'inst.hospital_id');
            })
            ->whereIn('plans.doctor_id', $doctorIds)
            ->where('dental_installment_payments.paid_at', '>=', $from)
            ->where('dental_installment_payments.paid_at', '<', $to)
            ->selectRaw('plans.doctor_id as doctor_id, sum(dental_installment_payments.amount) as collected')
            ->groupBy('plans.doctor_id')
            ->get()
            ->keyBy('doctor_id');

        $legacyCollections = DentalInstallment::forClinic($clinic)
            ->join('dental_treatment_plans as plans', function ($join) {
                $join->on('plans.id', '=', 'dental_installments.treatment_plan_id')
                    ->on('plans.hospital_id', '=', 'dental_installments.hospital_id');
            })
            ->whereIn('plans.doctor_id', $doctorIds)
            ->where('dental_installments.paid_amount', '>', 0)
            ->where('dental_installments.paid_at', '>=', $from)
            ->where('dental_installments.paid_at', '<', $to)
            ->withSum('payments as recorded_payments_sum', 'amount')
            ->get(['dental_installments.id', 'dental_installments.paid_amount', 'plans.doctor_id as doctor_id'])
            ->groupBy('doctor_id')
            ->map(fn ($rows): float => round($rows->sum(function ($row): float {
                $recorded = (float) ($row->recorded_payments_sum ?? 0);

                return max(0.0, round((float) $row->paid_amount - $recorded, 2));
            }), 2));

        $planStats = DentalTreatmentPlan::forClinic($clinic)
            ->whereIn('doctor_id', $doctorIds)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->selectRaw('doctor_id, count(*) as plans_created')
            ->selectRaw('sum(case when is_accepted = 1 then 1 else 0 end) as plans_accepted')
            ->groupBy('doctor_id')
            ->get()
            ->keyBy('doctor_id');

        return $doctors->map(function (Doctor $doctor) use ($appointmentStats, $productionStats, $planStats, $collectionStats, $legacyCollections): array {
            $apt = $appointmentStats->get($doctor->id);
            $prod = $productionStats->get($doctor->id);
            $plan = $planStats->get($doctor->id);

            $plansCreated = (int) ($plan->plans_created ?? 0);
            $plansAccepted = (int) ($plan->plans_accepted ?? 0);
            $productionValue = round((float) ($prod->production_value ?? 0), 2);
            $commissionRate = round((float) ($doctor->dental_commission_rate ?? 0), 2);
            $collectedValue = round((float) ($collectionStats->get($doctor->id)->collected ?? 0) + (float) ($legacyCollections->get($doctor->id) ?? 0), 2);

            return [
                'doctor_id' => $doctor->id,
                'doctor_name' => $doctor->user?->name ?? '—',
                'role' => $doctor->user ? DentalPermissions::role($doctor->user) : 'owner',
                'is_active' => (bool) $doctor->is_active,
                'appointments_total' => (int) ($apt->total_count ?? 0),
                'appointments_completed' => (int) ($apt->completed_count ?? 0),
                'no_shows' => (int) ($apt->no_show_count ?? 0),
                'procedures_completed' => (int) ($prod->procedures_completed ?? 0),
                'production_value' => $productionValue,
                'collections_value' => $collectedValue,
                'commission_rate' => $commissionRate,
                'commission_value' => round($productionValue * ($commissionRate / 100), 2),
                'plans_created' => $plansCreated,
                'plans_accepted' => $plansAccepted,
                'acceptance_rate' => $plansCreated > 0 ? round($plansAccepted / $plansCreated * 100, 1) : 0.0,
            ];
        })
            ->sort(function (array $a, array $b): int {
                if ($a['production_value'] !== $b['production_value']) {
                    return $b['production_value'] <=> $a['production_value'];
                }

                return $b['appointments_completed'] <=> $a['appointments_completed'];
            })
            ->values()
            ->all();
    }

    /**
     * Daily register / shift close-out report for a single calendar date.
     *
     * @return array<string, mixed>
     */
    public function dailyCloseout(Hospital $clinic, CarbonInterface $date): array
    {
        $start = $date->copy()->startOfDay();
        $end = $start->copy()->addDay();

        $transactions = DentalInstallmentPayment::with(['patient', 'collector', 'installment', 'creditNote'])
            ->forClinic($clinic)
            ->where('paid_at', '>=', $start)
            ->where('paid_at', '<', $end)
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $grossCollected = 0.0;
        $totalRefunded = 0.0;
        $byMethod = [
            'cash' => 0.0,
            'card' => 0.0,
            'bank_transfer' => 0.0,
        ];
        $collectors = [];

        foreach ($transactions as $tx) {
            $amount = round((float) $tx->amount, 2);
            $method = in_array($tx->payment_method, ['cash', 'card', 'bank_transfer', 'digital_wallet'], true) ? $tx->payment_method : 'cash';
            if ($method === 'digital_wallet' && ! array_key_exists('digital_wallet', $byMethod)) {
                $byMethod['digital_wallet'] = 0.0;
            }

            if ($amount >= 0) {
                $grossCollected += $amount;
            } else {
                $totalRefunded += abs($amount);
            }

            $byMethod[$method] += $amount;

            $collectorKey = (string) ($tx->collected_by ?? 'unknown');
            if (! isset($collectors[$collectorKey])) {
                $collectors[$collectorKey] = [
                    'collector_name' => $tx->collector?->name ?? '—',
                    'count' => 0,
                    'cash' => 0.0,
                    'card' => 0.0,
                    'bank_transfer' => 0.0,
                    'digital_wallet' => 0.0,
                    'refunds' => 0.0,
                    'net' => 0.0,
                ];
            }

            $collectors[$collectorKey]['count']++;
            $collectors[$collectorKey][$method] += $amount;
            if ($amount < 0) {
                $collectors[$collectorKey]['refunds'] += abs($amount);
            }
            $collectors[$collectorKey]['net'] += $amount;
        }

        $byMethod = array_map(fn (float $v): float => round($v, 2), $byMethod);
        $byCollector = array_values(array_map(function (array $row): array {
            return [
                'collector_name' => $row['collector_name'],
                'count' => $row['count'],
                'cash' => round($row['cash'], 2),
                'card' => round($row['card'], 2),
                'bank_transfer' => round($row['bank_transfer'], 2),
                'digital_wallet' => round($row['digital_wallet'], 2),
                'refunds' => round($row['refunds'], 2),
                'net' => round($row['net'], 2),
            ];
        }, $collectors));

        $grossCollected = round($grossCollected, 2);
        $totalRefunded = round($totalRefunded, 2);

        return [
            'date' => $start->toDateString(),
            'gross_collected' => $grossCollected,
            'total_refunded' => $totalRefunded,
            'net_collected' => round($grossCollected - $totalRefunded, 2),
            'by_method' => $byMethod,
            'by_collector' => $byCollector,
            'transactions' => $transactions,
        ];
    }
}
