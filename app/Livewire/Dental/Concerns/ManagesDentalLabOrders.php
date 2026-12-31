<?php

namespace App\Livewire\Dental\Concerns;

use App\Enums\Dental\DentalLabOrderStatus;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalToothRecord;
use App\Support\DentalClinicContext;
use App\Support\WhatsAppLink;
use Illuminate\Support\Facades\Auth;

trait ManagesDentalLabOrders
{
    public string $labSearch = '';

    public string $labStatusFilter = 'all';

    public bool $showLabModal = false;

    public string $labPatientId = '';

    public string $labToothNumber = '';

    public string $labMaterial = 'Zirconia Crown';

    public string $labShade = 'A2';

    public string $labName = '';

    public string $labWhatsapp = '';

    public string $labDueDate = '';

    public string $labCost = '';

    public string $labNotes = '';

    public function updatingLabSearch(): void
    {
        $this->resetPage('labsPage');
    }

    public function updatingLabStatusFilter(): void
    {
        $this->resetPage('labsPage');
    }

    public function openLabModal(): void
    {
        $this->resetValidation();
        $this->modalPatientSearch = '';
        $this->showLabModal = true;
    }

    public function createLabOrder(): void
    {
        $ctx = $this->context('finance');

        $this->validate([
            'labPatientId' => ['required', 'integer'],
            'labToothNumber' => ['nullable', 'integer', DentalToothRecord::fdiRule()],
            'labMaterial' => ['required', 'string', 'max:120'],
            'labName' => ['required', 'string', 'max:160'],
            'labShade' => ['nullable', 'string', 'max:32'],
            'labWhatsapp' => ['nullable', 'string', 'max:40'],
            'labDueDate' => ['nullable', 'date'],
            'labCost' => ['nullable', 'numeric', 'min:0'],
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
            'lab_cost' => $this->labCost !== '' ? round((float) $this->labCost, 2) : 0,
            'lab_paid' => false,
            'notes' => $this->labNotes !== '' ? $this->labNotes : null,
        ]);

        $this->showLabModal = false;
        $this->modalPatientSearch = '';
        $this->labPatientId = '';
        $this->labToothNumber = '';
        $this->labCost = '';
        $this->labNotes = '';
        $this->activeTab = 'labs';
        $this->resetPage('labsPage');
        $this->flashMessage = __('dental.settings.saved');
    }

    public function toggleLabPaid(int $orderId): void
    {
        $ctx = $this->context('finance');
        $order = DentalLabOrder::forClinic($ctx->clinic)->findOrFail($orderId);
        $nowPaid = ! (bool) $order->lab_paid;
        $order->update([
            'lab_paid' => $nowPaid,
            'lab_paid_at' => $nowPaid ? now() : null,
        ]);
        $this->flashMessage = __('dental.settings.saved');
    }

    public function updateLabStatus(int $orderId, string $status): void
    {
        if (! in_array($status, DentalLabOrderStatus::values(), true)) {
            return;
        }

        $ctx = $this->context('finance');
        $order = DentalLabOrder::forClinic($ctx->clinic)->findOrFail($orderId);
        $order->update([
            'status' => $status,
            'status_updated_at' => now(),
        ]);
        $this->flashMessage = __('dental.lab_statuses.'.$status);
    }

    /**
     * @return array{paginator: \Illuminate\Contracts\Pagination\LengthAwarePaginator, rows: \Illuminate\Support\Collection}
     */
    protected function buildLabOrdersData(DentalClinicContext $ctx, string $locale): array
    {
        $clinic = $ctx->clinic;
        $labSearchTerm = trim($this->labSearch);

        $paginator = DentalLabOrder::with(['patient', 'doctor.user'])
            ->forClinic($clinic)
            ->when($labSearchTerm !== '', function ($query) use ($labSearchTerm) {
                $query->where(function ($sub) use ($labSearchTerm) {
                    $sub->where('lab_name', 'like', "%{$labSearchTerm}%")
                        ->orWhere('material', 'like', "%{$labSearchTerm}%")
                        ->orWhereHas('patient', function ($pq) use ($labSearchTerm) {
                            $pq->where('name', 'like', "%{$labSearchTerm}%")
                                ->orWhere('phone', 'like', "%{$labSearchTerm}%");
                        });
                });
            })
            ->when($this->labStatusFilter !== 'all', fn ($q) => $q->where('status', $this->labStatusFilter))
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'labsPage');

        $rows = $paginator->getCollection()->map(function (DentalLabOrder $order) use ($clinic, $locale) {
            $url = $order->tracking_url;

            return [
                'model' => $order,
                'tracking_url' => $url,
                'wa_lab' => WhatsAppLink::labOrderTracking($order, $clinic, $url, $locale),
            ];
        });

        return ['paginator' => $paginator, 'rows' => $rows];
    }
}
