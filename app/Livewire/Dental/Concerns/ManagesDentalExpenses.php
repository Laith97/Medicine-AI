<?php

namespace App\Livewire\Dental\Concerns;

use App\Models\Dental\DentalExpense;
use App\Services\Dental\DentalAnalyticsService;
use App\Support\DentalClinicContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

trait ManagesDentalExpenses
{
    public string $expenseSearch = '';

    public string $expenseCategoryFilter = 'all';

    public string $expenseMonth = '';

    public bool $showExpenseModal = false;

    public string $expenseCategory = 'supplies';

    public string $expenseDescription = '';

    public string $expenseVendor = '';

    public string $expenseAmount = '';

    public string $expenseMethod = 'cash';

    public string $expenseDate = '';

    public string $expenseNotes = '';

    public function updatingExpenseSearch(): void
    {
        $this->resetPage('expensesPage');
    }

    public function updatingExpenseCategoryFilter(): void
    {
        $this->resetPage('expensesPage');
    }

    public function updatingExpenseMonth(): void
    {
        $this->resetPage('expensesPage');
    }

    public function openExpenseModal(): void
    {
        $this->resetValidation();
        $this->expenseCategory = 'supplies';
        $this->expenseDescription = '';
        $this->expenseVendor = '';
        $this->expenseAmount = '';
        $this->expenseMethod = 'cash';
        $this->expenseDate = today()->toDateString();
        $this->expenseNotes = '';
        $this->showExpenseModal = true;
    }

    public function createExpense(): void
    {
        $ctx = $this->context('finance');

        $this->validate([
            'expenseCategory' => ['required', Rule::in(DentalExpense::CATEGORIES)],
            'expenseDescription' => ['required', 'string', 'max:255'],
            'expenseVendor' => ['nullable', 'string', 'max:160'],
            'expenseAmount' => ['required', 'numeric', 'min:0.01'],
            'expenseMethod' => ['required', Rule::in(DentalExpense::PAYMENT_METHODS)],
            'expenseDate' => ['required', 'date'],
            'expenseNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        DentalExpense::create([
            'hospital_id' => $ctx->clinicId(),
            'category' => $this->expenseCategory,
            'description' => trim($this->expenseDescription),
            'vendor' => trim($this->expenseVendor) !== '' ? trim($this->expenseVendor) : null,
            'amount' => round((float) $this->expenseAmount, 2),
            'payment_method' => $this->expenseMethod,
            'expense_date' => $this->expenseDate,
            'notes' => trim($this->expenseNotes) !== '' ? trim($this->expenseNotes) : null,
            'recorded_by' => Auth::id(),
        ]);

        $this->showExpenseModal = false;
        $this->activeTab = 'expenses';
        $this->expenseMonth = Carbon::parse($this->expenseDate)->format('Y-m');
        $this->resetPage('expensesPage');
        $this->flashMessage = __('dental.settings.saved');
    }

    public function deleteExpense(int $expenseId): void
    {
        $ctx = $this->context('finance');
        $expense = DentalExpense::forClinic($ctx->clinic)->findOrFail($expenseId);
        $expense->delete();
        $this->flashMessage = __('dental.settings.deleted');
    }

    /**
     * @return array{paginator: \Illuminate\Contracts\Pagination\LengthAwarePaginator, pnl: array<string, mixed>}
     */
    protected function buildExpensesData(DentalClinicContext $ctx): array
    {
        $clinic = $ctx->clinic;

        try {
            $monthStart = Carbon::createFromFormat('Y-m', $this->expenseMonth ?: now()->format('Y-m'))->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now()->startOfMonth();
        }
        $monthEnd = $monthStart->copy()->addMonth();

        $expTerm = trim($this->expenseSearch);
        $paginator = DentalExpense::with('recorder')
            ->forClinic($clinic)
            ->whereDate('expense_date', '>=', $monthStart->toDateString())
            ->whereDate('expense_date', '<', $monthEnd->toDateString())
            ->when($this->expenseCategoryFilter !== 'all', fn ($q) => $q->where('category', $this->expenseCategoryFilter))
            ->when($expTerm !== '', function ($q) use ($expTerm) {
                $q->where(function ($sub) use ($expTerm) {
                    $sub->where('description', 'like', "%{$expTerm}%")
                        ->orWhere('vendor', 'like', "%{$expTerm}%");
                });
            })
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'expensesPage');

        $pnl = app(DentalAnalyticsService::class)->profitAndLoss($clinic, $monthStart, $monthEnd);

        return [
            'paginator' => $paginator,
            'pnl' => [
                'month' => $monthStart->format('Y-m'),
                'revenue' => $pnl['revenue'],
                'lab_costs' => $pnl['lab_costs'],
                'expenses' => $pnl['expenses'],
                'net_profit' => $pnl['net_profit'],
            ],
        ];
    }
}
