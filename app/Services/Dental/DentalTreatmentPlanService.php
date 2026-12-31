<?php

namespace App\Services\Dental;

use App\Models\Dental\DentalChart;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DentalTreatmentPlanService
{
    public function getOrCreateChart(Hospital $clinic, User $patient, ?int $updatedBy = null): DentalChart
    {
        $defaultDentition = ($patient->date_of_birth && $patient->date_of_birth->age < 12)
            ? 'deciduous'
            : 'adult';

        return DentalChart::firstOrCreate(
            [
                'hospital_id' => $clinic->id,
                'patient_id' => $patient->id,
            ],
            [
                'dentition_type' => $defaultDentition,
                'updated_by' => $updatedBy,
            ]
        );
    }

    public function getOrCreateActivePlan(Hospital $clinic, User $patient, ?Doctor $doctor = null): DentalTreatmentPlan
    {
        $plan = DentalTreatmentPlan::where('hospital_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->whereIn('status', ['active', 'draft'])
            ->latest('id')
            ->first();

        if ($plan) {
            return $plan;
        }

        return DentalTreatmentPlan::create([
            'hospital_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor?->id,
            'title' => 'Treatment Plan',
            'status' => 'active',
            'total_amount' => 0,
            'discount_amount' => 0,
            'net_amount' => 0,
        ]);
    }

    public function recalculatePlanTotals(DentalTreatmentPlan $plan): DentalTreatmentPlan
    {
        $total = round((float) DentalToothRecord::where('treatment_plan_id', $plan->id)
            ->where('hospital_id', $plan->hospital_id)
            ->sum('price'), 2);

        $discount = max(0.0, min((float) $plan->discount_amount, $total));
        $net = round($total - $discount, 2);

        $plan->forceFill([
            'total_amount' => $total,
            'discount_amount' => $discount,
            'net_amount' => $net,
        ])->save();

        return $plan->fresh();
    }

    /**
     * Automatically keep the patient's installment ledger synchronized with the
     * treatment plan net amount while preserving all collected/partial payments.
     */
    public function reconcileLedgerForPlan(DentalTreatmentPlan $plan): DentalTreatmentPlan
    {
        $plan = $this->recalculatePlanTotals($plan);

        $existingInstallments = DentalInstallment::where('treatment_plan_id', $plan->id)
            ->where('hospital_id', $plan->hospital_id)
            ->orderBy('installment_number')
            ->get();

        $paidOrPartial = $existingInstallments->filter(
            fn (DentalInstallment $inst) => (float) $inst->paid_amount > 0 || $inst->status === 'paid'
        );
        $unpaid = $existingInstallments->filter(
            fn (DentalInstallment $inst) => (float) $inst->paid_amount <= 0 && $inst->status !== 'paid'
        );

        $alreadyPaid = round((float) $paidOrPartial->sum('paid_amount'), 2);
        $remainingBalance = max(0.0, round((float) $plan->net_amount - $alreadyPaid, 2));
        $earliestDue = $unpaid->whereNotNull('due_date')->sortBy('due_date')->first()?->due_date;
        $firstDueDate = $earliestDue ? Carbon::parse($earliestDue) : now();

        if ((float) $plan->net_amount <= 0 || $remainingBalance <= 0) {
            if ($unpaid->isNotEmpty() || $paidOrPartial->isNotEmpty()) {
                $this->syncInstallments($plan, 1, $firstDueDate);
            }

            return $plan->fresh();
        }

        // Only auto-create or rebalance ledger rows when balance > 0
        $targetCount = max(1, $unpaid->count());
        $this->syncInstallments($plan, $targetCount, $firstDueDate);

        return $plan->fresh();
    }

    /**
     * Sync unpaid treatment plan balance across N installments while preserving
     * any already-collected/partially-paid installments.
     */
    public function syncInstallments(
        DentalTreatmentPlan $plan,
        int $installmentCount,
        ?Carbon $firstDueDate = null
    ): Collection {
        $count = max(1, min(12, $installmentCount));
        $startDate = ($firstDueDate ?? now())->copy()->startOfDay();

        return DB::transaction(function () use ($plan, $count, $startDate) {
            $plan = $this->recalculatePlanTotals($plan);

            $existingPaidOrPartial = DentalInstallment::where('treatment_plan_id', $plan->id)
                ->where('hospital_id', $plan->hospital_id)
                ->where(function ($q) {
                    $q->where('paid_amount', '>', 0)->orWhere('status', 'paid');
                })
                ->orderBy('installment_number')
                ->get();

            // Delete only completely unpaid installments so payment history is never lost
            DentalInstallment::where('treatment_plan_id', $plan->id)
                ->where('hospital_id', $plan->hospital_id)
                ->where('paid_amount', '<=', 0)
                ->where('status', '!=', 'paid')
                ->delete();

            $alreadyAllocatedToPaid = round((float) $existingPaidOrPartial->sum('paid_amount'), 2);
            $remainingBalance = max(0.0, round((float) $plan->net_amount - $alreadyAllocatedToPaid, 2));

            // Keep existing paid rows at their paid amount so total matches net_amount
            foreach ($existingPaidOrPartial as $idx => $paidRow) {
                $paidAmount = round((float) $paidRow->paid_amount, 2);
                $paidRow->forceFill([
                    'total_amount' => $paidAmount,
                    'status' => 'paid',
                    'installment_number' => $idx + 1,
                ])->save();
            }

            $existingCount = $existingPaidOrPartial->count();
            $totalInstallments = $existingCount + ($remainingBalance > 0 ? $count : 0);

            if ($remainingBalance > 0) {
                $baseCents = (int) floor(($remainingBalance * 100) / $count);
                $remainderCents = (int) round($remainingBalance * 100) - ($baseCents * $count);

                for ($i = 1; $i <= $count; $i++) {
                    $cents = $baseCents + ($i === $count ? $remainderCents : 0);
                    $amount = round($cents / 100, 2);

                    DentalInstallment::create([
                        'hospital_id' => $plan->hospital_id,
                        'patient_id' => $plan->patient_id,
                        'treatment_plan_id' => $plan->id,
                        'installment_number' => $existingCount + $i,
                        'total_installments' => $totalInstallments,
                        'total_amount' => $amount,
                        'paid_amount' => 0,
                        'due_date' => $startDate->copy()->addMonths($i - 1)->toDateString(),
                        'status' => 'pending',
                    ]);
                }
            }

            // Update total_installments count on preserved paid rows
            if ($totalInstallments > 0) {
                DentalInstallment::where('treatment_plan_id', $plan->id)
                    ->where('hospital_id', $plan->hospital_id)
                    ->update(['total_installments' => $totalInstallments]);
            }

            return DentalInstallment::where('treatment_plan_id', $plan->id)
                ->where('hospital_id', $plan->hospital_id)
                ->orderBy('installment_number')
                ->get();
        });
    }

    /**
     * Record a full or partial payment on an installment with overpayment protection.
     */
    public function collectPayment(
        DentalInstallment $installment,
        float $amount,
        string $paymentMethod,
        User $collector,
        ?string $notes = null
    ): DentalInstallment {
        if (! in_array($paymentMethod, ['cash', 'card'], true)) {
            throw ValidationException::withMessages(['payment_method' => 'Invalid payment method.']);
        }

        return DB::transaction(function () use ($installment, $amount, $paymentMethod, $collector, $notes) {
            $locked = DentalInstallment::whereKey($installment->id)->lockForUpdate()->firstOrFail();

            // Legacy installments can carry recorded paid_amount without payment rows.
            // Materialize that remainder once (dated to the original paid_at) before the
            // installment's paid_at is advanced by this new payment.
            $recordedPayments = round((float) $locked->payments()->sum('amount'), 2);
            $legacyRemainder = round((float) $locked->paid_amount - $recordedPayments, 2);

            if ($legacyRemainder > 0.001) {
                DentalInstallmentPayment::create([
                    'hospital_id' => $locked->hospital_id,
                    'dental_installment_id' => $locked->id,
                    'patient_id' => $locked->patient_id,
                    'amount' => $legacyRemainder,
                    'payment_method' => $locked->payment_method ?: $paymentMethod,
                    'receipt_number' => $locked->receipt_number,
                    'collected_by' => $locked->collected_by,
                    'paid_at' => $locked->paid_at ?? $locked->created_at ?? now(),
                ]);
            }

            $remaining = $locked->remaining_amount;
            $roundedAmount = round($amount, 2);

            if ($roundedAmount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }

            if ($roundedAmount > $remaining + 0.001) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount exceeds the remaining installment balance ('.number_format($remaining, 2).').',
                ]);
            }

            $newPaid = round((float) $locked->paid_amount + $roundedAmount, 2);
            $isPaid = $newPaid >= round((float) $locked->total_amount, 2) - 0.001;
            if ($isPaid) {
                $newPaid = (float) $locked->total_amount;
            }

            $receiptNumber = $locked->receipt_number ?: $this->generateReceiptNumber($locked->hospital_id);

            $paidAt = now();
            $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

            $locked->forceFill([
                'paid_amount' => $newPaid,
                'status' => $isPaid ? 'paid' : 'partial',
                'payment_method' => $paymentMethod,
                'paid_at' => $paidAt,
                'collected_by' => $collector->id,
                'receipt_number' => $receiptNumber,
                'notes' => $cleanNotes ?? $locked->notes,
            ])->save();

            DentalInstallmentPayment::create([
                'hospital_id' => $locked->hospital_id,
                'dental_installment_id' => $locked->id,
                'patient_id' => $locked->patient_id,
                'amount' => $roundedAmount,
                'payment_method' => $paymentMethod,
                'receipt_number' => $receiptNumber,
                'collected_by' => $collector->id,
                'paid_at' => $paidAt,
                'notes' => $cleanNotes,
            ]);

            return $locked->fresh(['patient', 'treatmentPlan', 'collector']);
        });
    }

    public function generateReceiptNumber(int $hospitalId): string
    {
        return sprintf('RCP-%d-%s-%s', $hospitalId, now()->format('Ymd'), strtoupper(Str::random(5)));
    }
}
