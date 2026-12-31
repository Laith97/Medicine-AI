<?php

namespace App\Services\Dental;

use App\Enums\Dental\DentalInstallmentStatus;
use App\Enums\Dental\DentalPaymentEntryType;
use App\Enums\Dental\DentalPaymentMethod;
use App\Enums\Dental\DentalTreatmentPlanStatus;
use App\Models\Dental\DentalChart;
use App\Models\Dental\DentalCreditNote;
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
    public const PAYMENT_METHODS = [
        DentalPaymentMethod::Cash->value,
        DentalPaymentMethod::Card->value,
        DentalPaymentMethod::BankTransfer->value,
        DentalPaymentMethod::DigitalWallet->value,
    ];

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
            ->where('status', DentalTreatmentPlanStatus::Active->value)
            ->orderByDesc('is_accepted')
            ->latest('id')
            ->first();

        if ($plan) {
            return $plan;
        }

        $draft = DentalTreatmentPlan::where('hospital_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->where('status', DentalTreatmentPlanStatus::Draft->value)
            ->latest('id')
            ->first();

        if ($draft) {
            return $draft;
        }

        return DentalTreatmentPlan::create([
            'hospital_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor?->id,
            'title' => 'Treatment Plan',
            'status' => DentalTreatmentPlanStatus::Active->value,
            'is_accepted' => false,
            'total_amount' => 0,
            'discount_amount' => 0,
            'net_amount' => 0,
        ]);
    }

    /**
     * Create a new treatment plan option (e.g., Good / Better / Best) as a draft,
     * optionally cloning all tooth records from an existing option without affecting billing.
     */
    public function createPlanOption(
        Hospital $clinic,
        User $patient,
        ?Doctor $doctor,
        string $title,
        ?string $optionLabel = null,
        ?DentalTreatmentPlan $cloneFrom = null
    ): DentalTreatmentPlan {
        return DB::transaction(function () use ($clinic, $patient, $doctor, $title, $optionLabel, $cloneFrom) {
            $groupId = null;

            if ($cloneFrom) {
                $groupId = $cloneFrom->option_group_id ?: (string) Str::uuid();
                if (! $cloneFrom->option_group_id) {
                    $cloneFrom->forceFill(['option_group_id' => $groupId])->save();
                }
            } else {
                $existingActive = DentalTreatmentPlan::where('hospital_id', $clinic->id)
                    ->where('patient_id', $patient->id)
                    ->whereIn('status', ['active', 'draft'])
                    ->latest('id')
                    ->first();

                if ($existingActive) {
                    $groupId = $existingActive->option_group_id ?: (string) Str::uuid();
                    if (! $existingActive->option_group_id) {
                        $existingActive->forceFill(['option_group_id' => $groupId])->save();
                    }
                } else {
                    $groupId = (string) Str::uuid();
                }
            }

            $newPlan = DentalTreatmentPlan::create([
                'hospital_id' => $clinic->id,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor?->id ?? $cloneFrom?->doctor_id,
                'title' => trim($title) !== '' ? trim($title) : 'Treatment Plan Option',
                'option_group_id' => $groupId,
                'option_label' => ($optionLabel !== null && trim($optionLabel) !== '') ? trim($optionLabel) : trim($title),
                'status' => DentalTreatmentPlanStatus::Draft->value,
                'is_accepted' => false,
                'total_amount' => 0,
                'discount_amount' => $cloneFrom ? (float) $cloneFrom->discount_amount : 0,
                'net_amount' => 0,
            ]);

            if ($cloneFrom) {
                $sourceRecords = DentalToothRecord::where('treatment_plan_id', $cloneFrom->id)
                    ->where('hospital_id', $clinic->id)
                    ->get();

                foreach ($sourceRecords as $rec) {
                    DentalToothRecord::create([
                        'hospital_id' => $clinic->id,
                        'dental_chart_id' => $rec->dental_chart_id,
                        'treatment_plan_id' => $newPlan->id,
                        'patient_id' => $patient->id,
                        'doctor_id' => $doctor?->id ?? $rec->doctor_id,
                        'tooth_number' => $rec->tooth_number,
                        'surface' => $rec->surface,
                        'procedure_id' => $rec->procedure_id,
                        'procedure_name_snapshot' => $rec->procedure_name_snapshot,
                        'status' => 'planned',
                        'phase' => (int) ($rec->phase ?: 1),
                        'price' => $rec->price,
                        'shade' => $rec->shade,
                        'notes' => $rec->notes,
                        'completed_at' => null,
                    ]);
                }
            }

            return $this->recalculatePlanTotals($newPlan);
        });
    }

    /**
     * Accept a treatment plan option, decline sibling options in the same group
     * (cleaning up only their completely unpaid non-voided installments), and
     * reconcile the billing ledger for the accepted plan.
     */
    public function acceptPlanOption(DentalTreatmentPlan $plan): DentalTreatmentPlan
    {
        return DB::transaction(function () use ($plan) {
            $plan->forceFill([
                'status' => DentalTreatmentPlanStatus::Active->value,
                'is_accepted' => true,
                'accepted_at' => now(),
            ])->save();

            if ($plan->option_group_id) {
                $siblings = DentalTreatmentPlan::where('hospital_id', $plan->hospital_id)
                    ->where('patient_id', $plan->patient_id)
                    ->where('option_group_id', $plan->option_group_id)
                    ->where('id', '!=', $plan->id)
                    ->get();

                foreach ($siblings as $sibling) {
                    $sibling->forceFill([
                        'status' => DentalTreatmentPlanStatus::Declined->value,
                        'is_accepted' => false,
                    ])->save();

                    $this->deleteCleanUnpaidInstallments($sibling);
                }
            }

            return $this->reconcileLedgerForPlan($plan);
        });
    }

    public function recalculatePlanTotals(DentalTreatmentPlan $plan): DentalTreatmentPlan
    {
        $total = round((float) DentalToothRecord::where('treatment_plan_id', $plan->id)
            ->where('hospital_id', $plan->hospital_id)
            ->sum('price'), 2);

        $discount = max(0.0, min((float) $plan->discount_amount, $total));
        $taxableBase = max(0.0, round($total - $discount, 2));

        $taxRate = (float) ($plan->hospital?->tax_rate ?? Hospital::whereKey($plan->hospital_id)->value('tax_rate') ?? 0);
        $taxAmount = $taxRate > 0 ? round($taxableBase * ($taxRate / 100), 2) : 0.0;
        $net = round($taxableBase + $taxAmount, 2);

        $plan->forceFill([
            'total_amount' => $total,
            'discount_amount' => $discount,
            'tax_amount' => $taxAmount,
            'net_amount' => $net,
        ])->save();

        return $plan->fresh();
    }

    /**
     * Automatically keep the patient's installment ledger synchronized with the
     * treatment plan net amount while preserving all collected/partial payments
     * and ignoring voided rows.
     */
    public function reconcileLedgerForPlan(DentalTreatmentPlan $plan): DentalTreatmentPlan
    {
        $plan = $this->recalculatePlanTotals($plan);

        $existingInstallments = DentalInstallment::where('treatment_plan_id', $plan->id)
            ->where('hospital_id', $plan->hospital_id)
            ->where('status', '!=', 'voided')
            ->withExists('payments')
            ->orderBy('installment_number')
            ->get();

        $paidOrPartial = $existingInstallments->filter(
            fn (DentalInstallment $inst) => (float) $inst->paid_amount > 0 || $inst->status === 'paid'
        );
        $unpaid = $existingInstallments->filter(
            fn (DentalInstallment $inst) => (float) $inst->paid_amount <= 0 && $inst->status !== 'paid' && ! $inst->payments_exists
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
     * any already-collected/partially-paid installments and leaving voided rows untouched.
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

            $taxRate = (float) (Hospital::whereKey($plan->hospital_id)->value('tax_rate') ?? 0);
            $taxableBase = max(0.0, round((float) $plan->total_amount - (float) $plan->discount_amount, 2));
            $planTaxAmount = $taxRate > 0 ? round($taxableBase * ($taxRate / 100), 2) : 0.0;

            $existingPaidOrPartial = DentalInstallment::where('treatment_plan_id', $plan->id)
                ->where('hospital_id', $plan->hospital_id)
                ->where('status', '!=', 'voided')
                ->where(function ($q) {
                    $q->where('paid_amount', '>', 0)->orWhere('status', 'paid');
                })
                ->orderBy('installment_number')
                ->get();

            // Delete only completely unpaid installments with no payment history so refunds & audit rows are never lost.
            $this->deleteCleanUnpaidInstallments($plan);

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
                $remainingTax = $planTaxAmount > 0 && (float) $plan->net_amount > 0
                    ? round($planTaxAmount * ($remainingBalance / (float) $plan->net_amount), 2)
                    : 0.0;
                $baseTaxCents = (int) floor(($remainingTax * 100) / $count);
                $remTaxCents = (int) round($remainingTax * 100) - ($baseTaxCents * $count);

                for ($i = 1; $i <= $count; $i++) {
                    $cents = $baseCents + ($i === $count ? $remainderCents : 0);
                    $amount = round($cents / 100, 2);
                    $taxCents = $baseTaxCents + ($i === $count ? $remTaxCents : 0);
                    $tax = $planTaxAmount > 0 ? round($taxCents / 100, 2) : 0.0;

                    DentalInstallment::create([
                        'hospital_id' => $plan->hospital_id,
                        'patient_id' => $plan->patient_id,
                        'treatment_plan_id' => $plan->id,
                        'installment_number' => $existingCount + $i,
                        'total_installments' => $totalInstallments,
                        'total_amount' => $amount,
                        'tax_amount' => $tax,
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
                    ->where('status', '!=', 'voided')
                    ->update(['total_installments' => $totalInstallments]);
            }

            return DentalInstallment::where('treatment_plan_id', $plan->id)
                ->where('hospital_id', $plan->hospital_id)
                ->where('status', '!=', 'voided')
                ->orderBy('installment_number')
                ->get();
        });
    }

    /**
     * Create a standalone non-tooth charge (e.g., consultation, whitening kit, radiograph, retainer).
     */
    public function createStandaloneCharge(
        Hospital $clinic,
        User $patient,
        string $description,
        float $subtotal,
        ?Carbon $dueDate = null,
        bool $applyTax = true,
        ?string $notes = null
    ): DentalInstallment {
        $cleanDescription = trim($description);
        if ($cleanDescription === '') {
            throw ValidationException::withMessages(['description' => 'Charge description is required.']);
        }

        $roundedSubtotal = round($subtotal, 2);
        if ($roundedSubtotal <= 0) {
            throw ValidationException::withMessages(['amount' => 'Charge amount must be greater than zero.']);
        }

        $taxRate = $applyTax ? (float) ($clinic->tax_rate ?? 0) : 0.0;
        $taxAmount = $taxRate > 0 ? round($roundedSubtotal * ($taxRate / 100), 2) : 0.0;
        $totalAmount = round($roundedSubtotal + $taxAmount, 2);

        return DentalInstallment::create([
            'hospital_id' => $clinic->id,
            'patient_id' => $patient->id,
            'treatment_plan_id' => null,
            'description' => $cleanDescription,
            'installment_number' => 1,
            'total_installments' => 1,
            'total_amount' => $totalAmount,
            'tax_amount' => $taxAmount,
            'paid_amount' => 0,
            'due_date' => ($dueDate ?? now())->toDateString(),
            'status' => 'pending',
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);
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
        if (! in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            throw ValidationException::withMessages(['payment_method' => 'Invalid payment method.']);
        }

        return DB::transaction(function () use ($installment, $amount, $paymentMethod, $collector, $notes) {
            $locked = DentalInstallment::whereKey($installment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'voided') {
                throw ValidationException::withMessages(['amount' => 'Cannot collect payment on a voided charge.']);
            }

            $this->materializeLegacyRemainder($locked, $paymentMethod);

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
                'entry_type' => DentalInstallmentPayment::TYPE_PAYMENT,
                'payment_method' => $paymentMethod,
                'receipt_number' => $receiptNumber,
                'collected_by' => $collector->id,
                'paid_at' => $paidAt,
                'notes' => $cleanNotes,
            ]);

            return $locked->fresh(['patient', 'treatmentPlan', 'collector']);
        });
    }

    /**
     * Refund part or all of the collected amount on an installment via a negative payment ledger entry.
     */
    public function refundPayment(
        DentalInstallment $installment,
        float $amount,
        string $paymentMethod,
        User $actor,
        string $reason
    ): DentalInstallment {
        if (! in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            throw ValidationException::withMessages(['payment_method' => 'Invalid payment method.']);
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages(['reason' => 'Refund reason is required.']);
        }

        $roundedAmount = round($amount, 2);
        if ($roundedAmount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Refund amount must be greater than zero.']);
        }

        return DB::transaction(function () use ($installment, $roundedAmount, $paymentMethod, $actor, $cleanReason) {
            $locked = DentalInstallment::whereKey($installment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'voided') {
                throw ValidationException::withMessages(['amount' => 'Cannot refund a voided charge.']);
            }

            $this->materializeLegacyRemainder($locked, $paymentMethod);

            $currentPaid = round((float) $locked->paid_amount, 2);
            if ($roundedAmount > $currentPaid + 0.001) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund amount exceeds the collected amount ('.number_format($currentPaid, 2).').',
                ]);
            }

            $newPaid = max(0.0, round($currentPaid - $roundedAmount, 2));
            $totalAmount = round((float) $locked->total_amount, 2);
            $newStatus = $newPaid <= 0.001
                ? 'pending'
                : ($newPaid >= $totalAmount - 0.001 ? 'paid' : 'partial');

            $refundedAt = now();
            $refundNumber = $this->generateRefundNumber($locked->hospital_id);

            $refundPayment = DentalInstallmentPayment::create([
                'hospital_id' => $locked->hospital_id,
                'dental_installment_id' => $locked->id,
                'patient_id' => $locked->patient_id,
                'amount' => -$roundedAmount,
                'entry_type' => DentalPaymentEntryType::Refund->value,
                'payment_method' => $paymentMethod,
                'receipt_number' => $refundNumber,
                'collected_by' => $actor->id,
                'paid_at' => $refundedAt,
                'notes' => $cleanReason,
            ]);

            $locked->forceFill([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
            ])->save();

            DentalCreditNote::create([
                'hospital_id' => $locked->hospital_id,
                'patient_id' => $locked->patient_id,
                'dental_installment_id' => $locked->id,
                'dental_installment_payment_id' => $refundPayment->id,
                'credit_note_number' => $this->generateCreditNoteNumber($locked->hospital_id),
                'amount' => $roundedAmount,
                'reason' => $cleanReason,
                'issued_by' => $actor->id,
                'issued_at' => $refundedAt,
            ]);

            return $locked->fresh(['patient', 'treatmentPlan', 'collector', 'payments']);
        });
    }

    /**
     * Void an unpaid installment/charge. Collected balances must be refunded first.
     */
    public function voidInstallment(
        DentalInstallment $installment,
        User $actor,
        string $reason
    ): DentalInstallment {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages(['reason' => 'Void reason is required.']);
        }

        return DB::transaction(function () use ($installment, $cleanReason) {
            $locked = DentalInstallment::whereKey($installment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'voided') {
                throw ValidationException::withMessages(['reason' => 'This charge is already voided.']);
            }

            if ((float) $locked->paid_amount > 0.001) {
                throw ValidationException::withMessages([
                    'reason' => 'Cannot void a charge with collected payments. Please refund first.',
                ]);
            }

            $locked->forceFill([
                'status' => 'voided',
                'voided_at' => now(),
                'void_reason' => $cleanReason,
            ])->save();

            return $locked->fresh(['patient', 'treatmentPlan', 'collector']);
        });
    }

    /**
     * Legacy installments can carry recorded paid_amount without payment rows.
     * Materialize that remainder once (dated to the original paid_at) before
     * any new payment or refund modifies paid_amount / paid_at.
     */
    private function materializeLegacyRemainder(DentalInstallment $locked, string $fallbackMethod): void
    {
        $recordedPayments = round((float) $locked->payments()->sum('amount'), 2);
        $legacyRemainder = round((float) $locked->paid_amount - $recordedPayments, 2);

        if ($legacyRemainder > 0.001) {
            DentalInstallmentPayment::create([
                'hospital_id' => $locked->hospital_id,
                'dental_installment_id' => $locked->id,
                'patient_id' => $locked->patient_id,
                'amount' => $legacyRemainder,
                'entry_type' => DentalInstallmentPayment::TYPE_PAYMENT,
                'payment_method' => $locked->payment_method ?: $fallbackMethod,
                'receipt_number' => $locked->receipt_number,
                'collected_by' => $locked->collected_by,
                'paid_at' => $locked->paid_at ?? $locked->created_at ?? now(),
            ]);
        }
    }

    public function generateReceiptNumber(int $hospitalId): string
    {
        return sprintf('RCP-%d-%s-%s', $hospitalId, now()->format('Ymd'), strtoupper(Str::random(5)));
    }

    public function generateRefundNumber(int $hospitalId): string
    {
        return sprintf('RFD-%d-%s-%s', $hospitalId, now()->format('Ymd'), strtoupper(Str::random(5)));
    }

    public function generateCreditNoteNumber(int $hospitalId): string
    {
        return sprintf('CN-%d-%s-%s', $hospitalId, now()->format('Ymd'), strtoupper(Str::random(5)));
    }

    /**
     * Delete only clean unpaid installments that have no payment ledger entries.
     */
    private function deleteCleanUnpaidInstallments(DentalTreatmentPlan $plan): void
    {
        DentalInstallment::where('treatment_plan_id', $plan->id)
            ->where('hospital_id', $plan->hospital_id)
            ->whereNotIn('status', [
                DentalInstallmentStatus::Paid->value,
                DentalInstallmentStatus::Voided->value,
            ])
            ->where('paid_amount', '<=', 0)
            ->whereDoesntHave('payments')
            ->delete();
    }
}
