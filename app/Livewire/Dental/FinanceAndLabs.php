<?php

namespace App\Livewire\Dental;

use App\Enums\Dental\DentalLabOrderStatus;
use App\Livewire\Dental\Concerns\InteractsWithDentalClinic;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalToothRecord;
use App\Services\Dental\DentalTreatmentPlanService;
use App\Support\WhatsAppLink;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class FinanceAndLabs extends Component
{
    use InteractsWithDentalClinic;

    public string $activeTab = 'payments';

    // Collect Payment Modal
    public ?int $collectingInstallmentId = null;

    public string $collectAmount = '';

    public string $collectMethod = 'cash';

    public string $collectNotes = '';

    public string $paymentError = '';

    // New Lab Order Modal
    public bool $showLabModal = false;

    public string $labPatientId = '';

    public string $labToothNumber = '';

    public string $labMaterial = 'Zirconia Crown';

    public string $labShade = 'A2';

    public string $labName = '';

    public string $labWhatsapp = '';

    public string $labDueDate = '';

    public string $labNotes = '';

    public string $flashMessage = '';

    public function mount(): void
    {
        $this->labDueDate = now()->addDays(5)->toDateString();
    }

    public function openCollectModal(int $installmentId): void
    {
        $ctx = $this->context();
        $inst = DentalInstallment::forClinic($ctx->clinic)->findOrFail($installmentId);

        $this->collectingInstallmentId = $inst->id;
        $this->collectAmount = number_format($inst->remaining_amount, 2, '.', '');
        $this->collectMethod = 'cash';
        $this->collectNotes = '';
        $this->paymentError = '';
    }

    public function confirmCollection(DentalTreatmentPlanService $planService): void
    {
        if (! $this->collectingInstallmentId) {
            return;
        }

        $ctx = $this->context();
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

    public function createLabOrder(): void
    {
        $ctx = $this->context();

        $this->validate([
            'labPatientId' => ['required', 'integer'],
            'labToothNumber' => ['nullable', 'integer', DentalToothRecord::fdiRule()],
            'labMaterial' => ['required', 'string', 'max:120'],
            'labName' => ['required', 'string', 'max:160'],
            'labShade' => ['nullable', 'string', 'max:32'],
            'labWhatsapp' => ['nullable', 'string', 'max:40'],
            'labDueDate' => ['nullable', 'date'],
        ]);

        $patient = $ctx->clinicPatientsQuery()->findOrFail((int) $this->labPatientId);
        $doctor = $ctx->resolveDoctorForUser(Auth::user());

        DentalLabOrder::create([
            'hospital_id' => $ctx->clinicId(),
            'patient_id' => $patient->id,
            'doctor_id' => $doctor?->id,
            'tooth_number' => $this->labToothNumber !== '' ? (int) $this->labToothNumber : null,
            'material' => $this->labMaterial,
            'shade' => $this->labShade !== '' ? strtoupper($this->labShade) : null,
            'lab_name' => $this->labName,
            'lab_whatsapp' => $this->labWhatsapp !== '' ? $this->labWhatsapp : null,
            'due_date' => $this->labDueDate !== '' ? $this->labDueDate : null,
            'status' => DentalLabOrderStatus::Sent->value,
            'notes' => $this->labNotes !== '' ? $this->labNotes : null,
        ]);

        $this->showLabModal = false;
        $this->labPatientId = '';
        $this->labToothNumber = '';
        $this->labNotes = '';
        $this->activeTab = 'labs';
        $this->flashMessage = __('dental.settings.saved');
    }

    public function updateLabStatus(int $orderId, string $status): void
    {
        if (! in_array($status, DentalLabOrderStatus::values(), true)) {
            return;
        }

        $ctx = $this->context();
        $order = DentalLabOrder::forClinic($ctx->clinic)->findOrFail($orderId);
        $order->update([
            'status' => $status,
            'status_updated_at' => now(),
        ]);
        $this->flashMessage = __('dental.lab_statuses.'.$status);
    }

    public function render()
    {
        $ctx = $this->context();
        $clinic = $ctx->clinic;
        $locale = $this->applyDentalLocale();

        $installments = DentalInstallment::with(['patient', 'treatmentPlan'])
            ->forClinic($clinic)
            ->orderByRaw("CASE WHEN status = 'paid' THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->limit(100)
            ->get()
            ->map(fn (DentalInstallment $inst) => [
                'model' => $inst,
                'wa_receipt' => WhatsAppLink::paymentReceipt($inst, $clinic, $locale),
                'wa_review' => $inst->patient ? WhatsAppLink::postVisitReview($inst->patient, $clinic, $locale) : null,
            ]);

        $labOrders = DentalLabOrder::with(['patient', 'doctor.user'])
            ->forClinic($clinic)
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function (DentalLabOrder $order) use ($clinic, $locale) {
                $url = $order->tracking_url;

                return [
                    'model' => $order,
                    'tracking_url' => $url,
                    'wa_lab' => WhatsAppLink::labOrderTracking($order, $clinic, $url, $locale),
                ];
            });

        $totalCollected = (float) DentalInstallment::forClinic($clinic)->sum('paid_amount');
        $totalScheduled = (float) DentalInstallment::forClinic($clinic)->sum('total_amount');
        $totalOutstanding = max(0.0, round($totalScheduled - $totalCollected, 2));
        $activeLabs = DentalLabOrder::forClinic($clinic)->where('status', '!=', DentalLabOrderStatus::Ready->value)->count();
        $readyLabs = DentalLabOrder::forClinic($clinic)->where('status', DentalLabOrderStatus::Ready->value)->count();
        $patients = $ctx->clinicPatientsQuery()->orderBy('name')->limit(150)->get(['id', 'name', 'phone']);

        return view('livewire.dental.finance-and-labs', [
            'clinic' => $clinic,
            'installments' => $installments,
            'labOrders' => $labOrders,
            'totalCollected' => $totalCollected,
            'totalOutstanding' => $totalOutstanding,
            'activeLabs' => $activeLabs,
            'readyLabs' => $readyLabs,
            'patients' => $patients,
        ]);
    }
}
