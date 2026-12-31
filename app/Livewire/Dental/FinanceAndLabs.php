<?php

namespace App\Livewire\Dental;

use App\Enums\Dental\DentalLabOrderStatus;
use App\Livewire\Dental\Concerns\InteractsWithDentalClinic;
use App\Livewire\Dental\Concerns\ManagesDentalCloseout;
use App\Livewire\Dental\Concerns\ManagesDentalExpenses;
use App\Livewire\Dental\Concerns\ManagesDentalLabOrders;
use App\Livewire\Dental\Concerns\ManagesDentalPayments;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use Livewire\Component;
use Livewire\WithPagination;

class FinanceAndLabs extends Component
{
    use InteractsWithDentalClinic,
        ManagesDentalCloseout,
        ManagesDentalExpenses,
        ManagesDentalLabOrders,
        ManagesDentalPayments,
        WithPagination;

    public function mount(): void
    {
        $this->labDueDate = now()->addDays(5)->toDateString();
        $this->chargeDueDate = today()->toDateString();
        $this->closeoutDate = today()->toDateString();
        $this->expenseMonth = now()->format('Y-m');
        $this->expenseDate = today()->toDateString();
    }

    public function render()
    {
        $ctx = $this->context('finance');
        $clinic = $ctx->clinic;
        $locale = $this->applyDentalLocale();

        $installmentsData = $this->buildInstallmentsData($ctx, $locale);
        $labsData = $this->buildLabOrdersData($ctx, $locale);

        $modalSearch = trim($this->modalPatientSearch);
        $patients = $ctx->clinicPatientsQuery()
            ->when($modalSearch !== '', function ($query) use ($modalSearch) {
                $query->where(function ($sub) use ($modalSearch) {
                    $sub->where('name', 'like', "%{$modalSearch}%")
                        ->orWhere('phone', 'like', "%{$modalSearch}%")
                        ->orWhere('email', 'like', "%{$modalSearch}%");
                });
            })
            ->orderBy('name')
            ->limit(25)
            ->get(['id', 'name', 'phone']);

        foreach ([$this->chargePatientId, $this->labPatientId] as $selectedId) {
            if ($selectedId !== '' && ! $patients->contains('id', (int) $selectedId)) {
                $found = $ctx->clinicPatientsQuery()->whereKey((int) $selectedId)->first(['id', 'name', 'phone']);
                if ($found) {
                    $patients->prepend($found);
                }
            }
        }

        $procedures = DentalProcedure::forClinic($clinic)->active()->orderBy('sort_order')->get();

        $closeoutReport = $this->buildCloseoutReport($ctx);

        $expensesPaginator = null;
        $monthlyPnl = null;
        if ($this->activeTab === 'expenses') {
            $expensesData = $this->buildExpensesData($ctx);
            $expensesPaginator = $expensesData['paginator'];
            $monthlyPnl = $expensesData['pnl'];
        }

        $totalCollected = (float) DentalInstallment::forClinic($clinic)->where('status', '!=', 'voided')->sum('paid_amount');
        $totalOutstanding = DentalInstallment::outstandingTotal($clinic);
        $activeLabs = DentalLabOrder::forClinic($clinic)->where('status', '!=', DentalLabOrderStatus::Ready->value)->count();
        $readyLabs = DentalLabOrder::forClinic($clinic)->where('status', DentalLabOrderStatus::Ready->value)->count();

        return view('livewire.dental.finance-and-labs', [
            'clinic' => $clinic,
            'installmentsPaginator' => $installmentsData['paginator'],
            'installments' => $installmentsData['rows'],
            'labOrdersPaginator' => $labsData['paginator'],
            'labOrders' => $labsData['rows'],
            'expensesPaginator' => $expensesPaginator,
            'monthlyPnl' => $monthlyPnl,
            'totalCollected' => $totalCollected,
            'totalOutstanding' => $totalOutstanding,
            'activeLabs' => $activeLabs,
            'readyLabs' => $readyLabs,
            'patients' => $patients,
            'procedures' => $procedures,
            'closeoutReport' => $closeoutReport,
        ]);
    }
}
