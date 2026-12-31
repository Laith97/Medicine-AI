<?php

namespace App\Livewire\Dental\Concerns;

use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Services\Dental\DentalTreatmentPlanService;
use App\Support\DentalClinicContext;
use App\Support\WhatsAppLink;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

trait ManagesDentalPayments
{
    public string $activeTab = 'payments';

    public string $search = '';

    public string $statusFilter = 'all';

    public string $modalPatientSearch = '';

    public ?int $collectingInstallmentId = null;

    public string $collectAmount = '';

    public string $collectMethod = 'cash';

    public string $collectNotes = '';

    public string $paymentError = '';

    public ?int $refundingInstallmentId = null;

    public string $refundAmount = '';

    public string $refundMethod = 'cash';

    public string $refundReason = '';

    public string $refundError = '';

    public ?int $voidingInstallmentId = null;

    public string $voidReason = '';

    public string $voidError = '';

    public bool $showChargeModal = false;

    public string $chargePatientId = '';

    public string $chargeProcedureId = '';

    public string $chargeDescription = '';

    public string $chargeAmount = '';

    public string $chargeDueDate = '';

    public bool $chargeApplyTax = true;

    public string $chargeNotes = '';

    public string $chargeError = '';

    public string $flashMessage = '';

    public function updatingSearch(): void
    {
        $this->resetPage('paymentsPage');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage('paymentsPage');
    }

    public function openChargeModal(): void
    {
        $this->resetValidation();
        $this->modalPatientSearch = '';
        $this->chargeError = '';
        $this->chargePatientId = '';
        $this->chargeProcedureId = '';
        $this->chargeDescription = '';
        $this->chargeAmount = '';
        $this->chargeDueDate = today()->toDateString();
        $this->chargeApplyTax = true;
        $this->chargeNotes = '';
        $this->showChargeModal = true;
    }

    public function updatedChargeProcedureId(string $value): void
    {
        if ($value === '') {
            return;
        }

        $ctx = $this->context('finance');
        $proc = DentalProcedure::forClinic($ctx->clinic)->find((int) $value);
        if ($proc) {
            $this->chargeDescription = $proc->localizedName();
            $this->chargeAmount = number_format((float) $proc->default_price, 2, '.', '');
        }
    }

    public function createCharge(DentalTreatmentPlanService $planService): void
    {
        $ctx = $this->context('finance');
        $this->chargeError = '';

        $this->validate([
            'chargePatientId' => ['required', 'integer'],
            'chargeDescription' => ['required', 'string', 'max:255'],
            'chargeAmount' => ['required', 'numeric', 'min:0.01'],
            'chargeDueDate' => ['nullable', 'date'],
            'chargeNotes' => ['nullable', 'string', 'max:500'],
        ]);

        $patient = $ctx->clinicPatientsQuery()->findOrFail((int) $this->chargePatientId);

        try {
            $dueDate = $this->chargeDueDate !== '' ? Carbon::parse($this->chargeDueDate) : now();
            $planService->createStandaloneCharge(
                $ctx->clinic,
                $patient,
                $this->chargeDescription,
                (float) $this->chargeAmount,
                $dueDate,
                $this->chargeApplyTax,
                $this->chargeNotes ?: null
            );

            $this->showChargeModal = false;
            $this->activeTab = 'payments';
            $this->resetPage('paymentsPage');
            $this->flashMessage = __('dental.settings.saved');
        } catch (ValidationException $e) {
            $this->chargeError = collect($e->errors())->flatten()->first() ?? 'Invalid charge.';
        }
    }

    public function openCollectModal(int $installmentId): void
    {
        $ctx = $this->context('finance');
        $inst = DentalInstallment::forClinic($ctx->clinic)->findOrFail($installmentId);

        $this->collectingInstallmentId = $inst->id;
        $this->collectAmount = number_format($inst->remaining_amount, 2, '.', '');
        $this->collectMethod = 'cash';
        $this->collectNotes = '';
        $this->paymentError = '';
    }

    public function confirmCollection(DentalTreatmentPlanService $planService): void
    {
        $ctx = $this->context('finance');

        if (! $this->collectingInstallmentId) {
            return;
        }

        $inst = DentalInstallment::forClinic($ctx->clinic)->findOrFail($this->collectingInstallmentId);

        try {
            $planService->collectPayment(
                $inst,
                (float) $this->collectAmount,
                $this->collectMethod,
                Auth::user(),
                $this->collectNotes ?: null
            );

            $this->collectingInstallmentId = null;
            $this->paymentError = '';
            $this->flashMessage = __('dental.settings.saved');
        } catch (ValidationException $e) {
            $this->paymentError = collect($e->errors())->flatten()->first() ?? 'Invalid payment.';
        }
    }

    public function openRefundModal(int $installmentId): void
    {
        $ctx = $this->context('finance');
        $inst = DentalInstallment::forClinic($ctx->clinic)->findOrFail($installmentId);

        $this->refundingInstallmentId = $inst->id;
        $this->refundAmount = number_format((float) $inst->paid_amount, 2, '.', '');
        $this->refundMethod = in_array($inst->payment_method, DentalTreatmentPlanService::PAYMENT_METHODS, true)
            ? $inst->payment_method
            : 'cash';
        $this->refundReason = '';
        $this->refundError = '';
    }

    public function confirmRefund(DentalTreatmentPlanService $planService): void
    {
        $ctx = $this->context('finance');

        if (! $this->refundingInstallmentId) {
            return;
        }

        $inst = DentalInstallment::forClinic($ctx->clinic)->findOrFail($this->refundingInstallmentId);

        try {
            $planService->refundPayment(
                $inst,
                (float) $this->refundAmount,
                $this->refundMethod,
                Auth::user(),
                $this->refundReason
            );

            $this->refundingInstallmentId = null;
            $this->refundError = '';
            $this->flashMessage = __('dental.settings.saved');
        } catch (ValidationException $e) {
            $this->refundError = collect($e->errors())->flatten()->first() ?? 'Invalid refund.';
        }
    }

    public function openVoidModal(int $installmentId): void
    {
        $ctx = $this->context('finance');
        $inst = DentalInstallment::forClinic($ctx->clinic)->findOrFail($installmentId);

        $this->voidingInstallmentId = $inst->id;
        $this->voidReason = '';
        $this->voidError = '';
    }

    public function confirmVoid(DentalTreatmentPlanService $planService): void
    {
        $ctx = $this->context('finance');

        if (! $this->voidingInstallmentId) {
            return;
        }

        $inst = DentalInstallment::forClinic($ctx->clinic)->findOrFail($this->voidingInstallmentId);

        try {
            $planService->voidInstallment($inst, Auth::user(), $this->voidReason);

            $this->voidingInstallmentId = null;
            $this->voidError = '';
            $this->flashMessage = __('dental.settings.saved');
        } catch (ValidationException $e) {
            $this->voidError = collect($e->errors())->flatten()->first() ?? 'Cannot void charge.';
        }
    }

    /**
     * @return array{paginator: \Illuminate\Contracts\Pagination\LengthAwarePaginator, rows: \Illuminate\Support\Collection}
     */
    protected function buildInstallmentsData(DentalClinicContext $ctx, string $locale): array
    {
        $clinic = $ctx->clinic;
        $searchTerm = trim($this->search);

        $paginator = DentalInstallment::with(['patient', 'treatmentPlan'])
            ->forClinic($clinic)
            ->when($searchTerm !== '', function ($query) use ($searchTerm) {
                $query->where(function ($sub) use ($searchTerm) {
                    $sub->where('description', 'like', "%{$searchTerm}%")
                        ->orWhere('receipt_number', 'like', "%{$searchTerm}%")
                        ->orWhereHas('patient', function ($pq) use ($searchTerm) {
                            $pq->where('name', 'like', "%{$searchTerm}%")
                                ->orWhere('phone', 'like', "%{$searchTerm}%");
                        });
                });
            })
            ->when($this->statusFilter !== 'all', function ($query) {
                if ($this->statusFilter === 'overdue') {
                    $query->whereNotIn('status', ['paid', 'voided'])
                        ->whereNotNull('due_date')
                        ->whereDate('due_date', '<', today()->toDateString());
                } else {
                    $query->where('status', $this->statusFilter);
                }
            })
            ->orderByRaw("CASE WHEN status = 'voided' THEN 2 WHEN status = 'paid' THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'paymentsPage');

        $rows = $paginator->getCollection()->map(fn (DentalInstallment $inst) => [
            'model' => $inst,
            'wa_receipt' => WhatsAppLink::paymentReceipt($inst, $clinic, $locale),
            'wa_review' => $inst->patient ? WhatsAppLink::postVisitReview($inst->patient, $clinic, $locale) : null,
            'wa_pay_link' => WhatsAppLink::paymentLink($inst, $clinic, $locale),
        ]);

        return ['paginator' => $paginator, 'rows' => $rows];
    }
}
