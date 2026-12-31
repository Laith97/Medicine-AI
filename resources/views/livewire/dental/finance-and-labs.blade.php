<div wire:poll.10s class="space-y-6">
    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ __('dental.finance.total_collected') }}</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">
                {{ number_format($totalCollected, 2) }} <span class="text-xs text-slate-400">{{ $clinic->currency ?: 'USD' }}</span>
            </p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ __('dental.finance.total_outstanding') }}</p>
            <p class="mt-2 text-2xl font-bold text-amber-600 tabular-nums">
                {{ number_format($totalOutstanding, 2) }} <span class="text-xs text-slate-400">{{ $clinic->currency ?: 'USD' }}</span>
            </p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ __('dental.finance.active_labs') }}</p>
            <p class="mt-2 text-2xl font-bold text-indigo-700 tabular-nums">{{ $activeLabs }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ __('dental.finance.ready_labs') }}</p>
            <p class="mt-2 text-2xl font-bold text-primary-700 tabular-nums">{{ $readyLabs }}</p>
        </div>
    </div>

    @if($flashMessage)
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-sm font-medium text-emerald-800">
            {{ $flashMessage }}
        </div>
    @endif

    {{-- Tabs & Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shadow-sm">
            <button type="button" wire:click="$set('activeTab', 'payments')"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ $activeTab === 'payments' ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                {{ __('dental.finance.tab_payments') }}
            </button>
            <button type="button" wire:click="$set('activeTab', 'labs')"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ $activeTab === 'labs' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                {{ __('dental.finance.tab_labs') }}
            </button>
            <button type="button" wire:click="$set('activeTab', 'expenses')"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ $activeTab === 'expenses' ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                {{ __('dental.finance.tab_expenses') }}
            </button>
            <button type="button" wire:click="$set('activeTab', 'closeout')"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ $activeTab === 'closeout' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                {{ __('dental.finance.tab_closeout') }}
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(\App\Support\DentalPermissions::can(auth()->user(), 'settings'))
                <a href="{{ route('dental.procedures.index') }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                    {{ __('dental.nav.settings') }}
                </a>
            @endif
            <a href="{{ route('dental.claims.index') }}"
               class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                {{ __('dental.finance.insurance_claims') }}
            </a>
            <details class="relative">
                <summary class="list-none cursor-pointer px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                    {{ __('dental.finance.export_csv') }} ▾
                </summary>
                <div class="absolute end-0 mt-1 w-44 rounded-xl bg-white border border-slate-200 shadow-lg p-1.5 z-40 space-y-0.5 text-xs">
                    <a href="{{ route('dental.finance.export', ['type' => 'payments']) }}" class="block px-3 py-1.5 rounded-lg hover:bg-slate-100 text-slate-700 font-medium">{{ __('dental.finance.export_payments') }}</a>
                    <a href="{{ route('dental.finance.export', ['type' => 'expenses']) }}" class="block px-3 py-1.5 rounded-lg hover:bg-slate-100 text-slate-700 font-medium">{{ __('dental.finance.export_expenses') }}</a>
                    <a href="{{ route('dental.finance.export', ['type' => 'pnl']) }}" class="block px-3 py-1.5 rounded-lg hover:bg-slate-100 text-slate-700 font-medium">{{ __('dental.finance.export_pnl') }}</a>
                    <a href="{{ route('dental.finance.export', ['type' => 'claims']) }}" class="block px-3 py-1.5 rounded-lg hover:bg-slate-100 text-slate-700 font-medium">{{ __('dental.finance.export_claims') }}</a>
                    <a href="{{ route('dental.finance.export', ['type' => 'doctors']) }}" class="block px-3 py-1.5 rounded-lg hover:bg-slate-100 text-slate-700 font-medium">{{ __('dental.finance.export_doctors') }}</a>
                </div>
            </details>
            <button type="button" wire:click="openChargeModal"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                + {{ __('dental.finance.new_charge') }}
            </button>
            <button type="button" wire:click="openExpenseModal"
                    class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold shadow-sm transition">
                + {{ __('dental.finance.add_expense') }}
            </button>
            <button type="button" wire:click="openLabModal"
                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                + {{ __('dental.finance.new_lab_order') }}
            </button>
        </div>
    </div>

    {{-- Payments & Installments Tab --}}
    @if($activeTab === 'payments')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-2.5 bg-slate-50/50">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="{{ __('dental.finance.search_payments') }}"
                       class="flex-1 min-w-[200px] rounded-xl border-slate-200 text-sm">
                <select wire:model.live="statusFilter" class="rounded-xl border-slate-200 text-sm">
                    <option value="all">{{ __('dental.finance.all_statuses') }}</option>
                    <option value="pending">{{ __('dental.installment_statuses.pending') }}</option>
                    <option value="partial">{{ __('dental.installment_statuses.partial') }}</option>
                    <option value="paid">{{ __('dental.installment_statuses.paid') }}</option>
                    <option value="overdue">{{ __('dental.installment_statuses.overdue') }}</option>
                    <option value="voided">{{ __('dental.installment_statuses.voided') }}</option>
                </select>
            </div>

            @if($installments->isEmpty())
                <div class="px-5 py-12 text-center text-sm text-slate-400">
                    {{ __('dental.finance.no_installments') }}
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-start">{{ __('dental.appointments.patient') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('dental.finance.due_amount') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('dental.finance.paid_amount') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('dental.chart.status') }}</th>
                                <th class="px-4 py-3 text-end">{{ __('dental.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($installments as $row)
                                @php
                                    $inst = $row['model'];
                                    $isVoided = $inst->status === 'voided';
                                    $statusStyle = match($inst->status) {
                                        'paid' => 'bg-emerald-100 text-emerald-800',
                                        'partial' => 'bg-primary-100 text-primary-800',
                                        'voided' => 'bg-slate-200 text-slate-600 line-through',
                                        default => $inst->is_overdue ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800',
                                    };
                                    $statusKey = $isVoided ? 'voided' : ($inst->is_overdue ? 'overdue' : $inst->status);
                                @endphp
                                <tr wire:key="inst-{{ $inst->id }}" class="{{ $isVoided ? 'opacity-65 bg-slate-50/60' : '' }}">
                                    <td class="px-4 py-3.5">
                                        <p class="font-bold text-slate-900">{{ $inst->patient?->name }}</p>
                                        <p class="text-xs text-slate-500">
                                            @if($inst->description)
                                                <span class="font-medium text-slate-700">{{ $inst->description }}</span>
                                            @else
                                                {{ __('dental.finance.installment_label', ['num' => $inst->installment_number, 'total' => $inst->total_installments]) }}
                                            @endif
                                            @if($inst->due_date) • {{ $inst->due_date->format('Y-m-d') }} @endif
                                            @if((float) $inst->tax_amount > 0)
                                                • {{ __('dental.receipt.tax') }}: {{ number_format((float) $inst->tax_amount, 2) }}
                                            @endif
                                        </p>
                                        @if($isVoided && $inst->void_reason)
                                            <p class="text-[11px] text-rose-700 mt-0.5">{{ $inst->void_reason }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 font-semibold text-slate-900 tabular-nums">
                                        {{ number_format((float) $inst->total_amount, 2) }}
                                    </td>
                                    <td class="px-4 py-3.5 tabular-nums">
                                        <span class="font-semibold text-emerald-700">{{ number_format((float) $inst->paid_amount, 2) }}</span>
                                        @if($inst->remaining_amount > 0)
                                            <span class="block text-[11px] text-amber-700">{{ __('dental.finance.remaining') }}: {{ number_format($inst->remaining_amount, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $statusStyle }}">
                                            {{ __('dental.installment_statuses.' . $statusKey) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            @if(!$isVoided && $inst->remaining_amount > 0)
                                                <button type="button" wire:click="openCollectModal({{ $inst->id }})"
                                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                                    {{ __('dental.finance.collect_payment') }}
                                                </button>
                                            @endif
                                            @if(!$isVoided && (float) $inst->paid_amount > 0)
                                                <button type="button" wire:click="openRefundModal({{ $inst->id }})"
                                                        class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold">
                                                    {{ __('dental.finance.refund') }}
                                                </button>
                                                <a href="{{ route('dental.installments.receipt', $inst->id) }}" target="_blank"
                                                   class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                                    {{ __('dental.finance.receipt_pdf') }}
                                                </a>
                                                @if($row['wa_receipt'])
                                                    <a href="{{ $row['wa_receipt'] }}" target="_blank" rel="noopener"
                                                       class="px-2.5 py-1.5 rounded-lg bg-green-600 hover:bg-green-700 text-white text-xs font-semibold">
                                                        {{ __('dental.finance.whatsapp_receipt') }}
                                                    </a>
                                                @endif
                                                @if($row['wa_review'])
                                                    <a href="{{ $row['wa_review'] }}" target="_blank" rel="noopener"
                                                       class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                                                        {{ __('dental.finance.google_review') }}
                                                    </a>
                                                @endif
                                            @endif
                                            @if(!$isVoided && (float) $inst->paid_amount <= 0)
                                                <button type="button" wire:click="openVoidModal({{ $inst->id }})"
                                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                                    {{ __('dental.finance.void') }}
                                                </button>
                                            @endif
                                            @if(!$isVoided && $inst->remaining_amount > 0)
                                                <button type="button"
                                                        onclick="navigator.clipboard.writeText('{{ $inst->payment_link_url }}'); this.innerText='{{ __('dental.today.copied') }}';"
                                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                                    {{ __('dental.finance.copy_payment_link') }}
                                                </button>
                                                @if($row['wa_pay_link'])
                                                    <a href="{{ $row['wa_pay_link'] }}" target="_blank" rel="noopener"
                                                       class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                                        {{ __('dental.finance.send_payment_link') }}
                                                    </a>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($installmentsPaginator->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">
                        {{ $installmentsPaginator->links() }}
                    </div>
                @endif
            @endif
        </div>

    {{-- Lab Orders Tab --}}
    @elseif($activeTab === 'labs')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-2.5 bg-slate-50/50">
                <input type="text"
                       wire:model.live.debounce.300ms="labSearch"
                       placeholder="{{ __('dental.finance.search_labs') }}"
                       class="flex-1 min-w-[200px] rounded-xl border-slate-200 text-sm">
                <select wire:model.live="labStatusFilter" class="rounded-xl border-slate-200 text-sm">
                    <option value="all">{{ __('dental.finance.all_statuses') }}</option>
                    <option value="sent">{{ __('dental.lab_statuses.sent') }}</option>
                    <option value="received">{{ __('dental.lab_statuses.received') }}</option>
                    <option value="in_progress">{{ __('dental.lab_statuses.in_progress') }}</option>
                    <option value="ready">{{ __('dental.lab_statuses.ready') }}</option>
                </select>
            </div>

            @if($labOrders->isEmpty())
                <div class="px-5 py-12 text-center text-sm text-slate-400">
                    {{ __('dental.finance.no_labs') }}
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($labOrders as $row)
                        @php
                            $order = $row['model'];
                            $labBadge = match($order->status) {
                                'ready' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'in_progress' => 'bg-primary-100 text-primary-800 border-primary-200',
                                'received' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <div wire:key="lab-{{ $order->id }}" class="p-4 sm:px-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">{{ $order->material }}</span>
                                    @if($order->tooth_number)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-bold">#{{ $order->tooth_number }}</span>
                                    @endif
                                    @if($order->shade)
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-xs font-semibold">{{ $order->shade }}</span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $labBadge }}">
                                        {{ __('dental.lab_statuses.' . $order->status) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500">
                                    {{ $order->patient?->name }} • {{ $order->lab_name }}
                                    @if($order->due_date) • {{ __('dental.chart.due_date') }}: {{ $order->due_date->format('Y-m-d') }} @endif
                                    @if((float) $order->lab_cost > 0)
                                        • <span class="font-semibold text-slate-700 tabular-nums">{{ __('dental.finance.lab_cost') }}: {{ number_format((float) $order->lab_cost, 2) }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if((float) $order->lab_cost > 0)
                                    <button type="button" wire:click="toggleLabPaid({{ $order->id }})"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border transition {{ $order->lab_paid ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-200 text-amber-700 hover:bg-amber-100' }}">
                                        {{ $order->lab_paid ? __('dental.finance.lab_paid') : __('dental.finance.lab_unpaid') }}
                                    </button>
                                @endif
                                <select wire:change="updateLabStatus({{ $order->id }}, $event.target.value)"
                                        class="rounded-lg border text-xs font-semibold py-1.5 px-2.5 {{ $labBadge }}">
                                    <option value="sent" @selected($order->status === 'sent')>{{ __('dental.lab_statuses.sent') }}</option>
                                    <option value="received" @selected($order->status === 'received')>{{ __('dental.lab_statuses.received') }}</option>
                                    <option value="in_progress" @selected($order->status === 'in_progress')>{{ __('dental.lab_statuses.in_progress') }}</option>
                                    <option value="ready" @selected($order->status === 'ready')>{{ __('dental.lab_statuses.ready') }}</option>
                                </select>
                                <button type="button"
                                        onclick="navigator.clipboard.writeText('{{ $row['tracking_url'] }}'); this.innerText='{{ __('dental.today.copied') }}';"
                                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                    {{ __('dental.finance.copy_tracking_link') }}
                                </button>
                                @if($row['wa_lab'])
                                    <a href="{{ $row['wa_lab'] }}" target="_blank" rel="noopener"
                                       class="px-3 py-1.5 rounded-lg bg-green-600 hover:bg-green-700 text-white text-xs font-semibold">
                                        {{ __('dental.finance.send_lab_whatsapp') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($labOrdersPaginator->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">
                        {{ $labOrdersPaginator->links() }}
                    </div>
                @endif
            @endif
        </div>

    {{-- Clinic Expenses & Monthly P&L Tab --}}
    @elseif($activeTab === 'expenses' && $monthlyPnl)
        <div class="space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h3 class="text-sm font-bold text-slate-900">{{ __('dental.finance.monthly_pnl') }}</h3>
                    <input type="month" wire:model.live="expenseMonth" class="rounded-xl border-slate-200 text-sm py-1.5 px-3">
                </div>
                <button type="button" wire:click="openExpenseModal"
                        class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">
                    + {{ __('dental.finance.add_expense') }}
                </button>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.analytics.revenue') }}</p>
                    <p class="mt-1 text-xl font-bold text-emerald-700 tabular-nums">{{ number_format($monthlyPnl['revenue'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.analytics.lab_costs') }}</p>
                    <p class="mt-1 text-xl font-bold text-indigo-700 tabular-nums">{{ number_format($monthlyPnl['lab_costs'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.analytics.expenses') }}</p>
                    <p class="mt-1 text-xl font-bold text-amber-700 tabular-nums">{{ number_format($monthlyPnl['expenses'], 2) }}</p>
                </div>
                <div class="rounded-2xl p-4 {{ $monthlyPnl['net_profit'] >= 0 ? 'bg-slate-900 text-white' : 'bg-rose-50 border border-rose-200 text-rose-800' }}">
                    <p class="text-[11px] {{ $monthlyPnl['net_profit'] >= 0 ? 'text-slate-300' : 'text-rose-700' }}">{{ __('dental.finance.net_profit') }}</p>
                    <p class="mt-1 text-xl font-bold tabular-nums">{{ number_format($monthlyPnl['net_profit'], 2) }}</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-2.5 bg-slate-50/50">
                    <input type="text"
                           wire:model.live.debounce.300ms="expenseSearch"
                           placeholder="{{ __('dental.common.search') }}"
                           class="flex-1 min-w-[200px] rounded-xl border-slate-200 text-sm">
                    <select wire:model.live="expenseCategoryFilter" class="rounded-xl border-slate-200 text-sm">
                        <option value="all">{{ __('dental.finance.all_statuses') }}</option>
                        @foreach(\App\Models\Dental\DentalExpense::CATEGORIES as $cat)
                            <option value="{{ $cat }}">{{ __('dental.finance.expense_categories.' . $cat) }}</option>
                        @endforeach
                    </select>
                </div>

                @if(!$expensesPaginator || $expensesPaginator->isEmpty())
                    <div class="px-5 py-12 text-center text-sm text-slate-400">
                        {{ __('dental.finance.expenses_empty') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-start">{{ __('dental.finance.expense_date') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('dental.finance.expense_category') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('dental.finance.description') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('dental.finance.vendor') }}</th>
                                    <th class="px-4 py-3 text-end">{{ __('dental.finance.due_amount') }}</th>
                                    <th class="px-4 py-3 text-end">{{ __('dental.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($expensesPaginator as $exp)
                                    <tr wire:key="exp-{{ $exp->id }}">
                                        <td class="px-4 py-3 text-xs text-slate-600 tabular-nums">{{ $exp->expense_date?->format('Y-m-d') }}</td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[11px] font-semibold">
                                                {{ __('dental.finance.expense_categories.' . $exp->category) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $exp->description }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-500">{{ $exp->vendor ?: '—' }}</td>
                                        <td class="px-4 py-3 text-end font-bold text-slate-900 tabular-nums">{{ number_format((float) $exp->amount, 2) }}</td>
                                        <td class="px-4 py-3 text-end">
                                            <button type="button" wire:click="deleteExpense({{ $exp->id }})"
                                                    class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                                {{ __('dental.common.delete') }}
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($expensesPaginator->hasPages())
                        <div class="px-4 py-3 border-t border-slate-100">
                            {{ $expensesPaginator->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>

    {{-- Daily Register / Shift Close-Out Tab --}}
    @elseif($activeTab === 'closeout' && $closeoutReport)
        <div class="space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h3 class="text-sm font-bold text-slate-900">{{ __('dental.finance.closeout_title') }}</h3>
                    <input type="date" wire:model.live="closeoutDate" class="rounded-xl border-slate-200 text-sm py-1.5 px-3">
                </div>
                <a href="{{ route('dental.finance.closeout.pdf', ['date' => $closeoutReport['date']]) }}" target="_blank" rel="noopener"
                   class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                    {{ __('dental.finance.print_closeout') }}
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3">
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.finance.gross_collected') }}</p>
                    <p class="mt-1 text-lg font-bold text-emerald-700 tabular-nums">{{ number_format($closeoutReport['gross_collected'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.finance.total_refunded') }}</p>
                    <p class="mt-1 text-lg font-bold text-rose-600 tabular-nums">{{ number_format($closeoutReport['total_refunded'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.finance.net_collected') }}</p>
                    <p class="mt-1 text-lg font-bold text-slate-900 tabular-nums">{{ number_format($closeoutReport['net_collected'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.finance.cash') }}</p>
                    <p class="mt-1 text-lg font-bold text-slate-800 tabular-nums">{{ number_format($closeoutReport['by_method']['cash'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.finance.card') }}</p>
                    <p class="mt-1 text-lg font-bold text-slate-800 tabular-nums">{{ number_format($closeoutReport['by_method']['card'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.finance.bank_transfer') }}</p>
                    <p class="mt-1 text-lg font-bold text-slate-800 tabular-nums">{{ number_format($closeoutReport['by_method']['bank_transfer'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-4">
                    <p class="text-[11px] text-slate-500">{{ __('dental.finance.digital_wallet') }}</p>
                    <p class="mt-1 text-lg font-bold text-slate-800 tabular-nums">{{ number_format($closeoutReport['by_method']['digital_wallet'] ?? 0, 2) }}</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h4 class="text-sm font-bold text-slate-900">{{ __('dental.finance.by_collector') }}</h4>
                </div>
                @if(empty($closeoutReport['by_collector']))
                    <div class="px-5 py-8 text-center text-sm text-slate-400">{{ __('dental.finance.no_transactions') }}</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-xs text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.staff.name') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.analytics.count') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.finance.cash') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.finance.card') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.finance.bank_transfer') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.finance.digital_wallet') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.finance.total_refunded') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.finance.net_collected') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($closeoutReport['by_collector'] as $row)
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $row['collector_name'] }}</td>
                                        <td class="px-4 py-2.5 tabular-nums">{{ $row['count'] }}</td>
                                        <td class="px-4 py-2.5 tabular-nums">{{ number_format($row['cash'], 2) }}</td>
                                        <td class="px-4 py-2.5 tabular-nums">{{ number_format($row['card'], 2) }}</td>
                                        <td class="px-4 py-2.5 tabular-nums">{{ number_format($row['bank_transfer'], 2) }}</td>
                                        <td class="px-4 py-2.5 tabular-nums">{{ number_format($row['digital_wallet'] ?? 0, 2) }}</td>
                                        <td class="px-4 py-2.5 tabular-nums text-rose-600">{{ number_format($row['refunds'], 2) }}</td>
                                        <td class="px-4 py-2.5 tabular-nums font-bold text-slate-900">{{ number_format($row['net'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h4 class="text-sm font-bold text-slate-900">{{ __('dental.finance.tab_payments') }}</h4>
                </div>
                @if($closeoutReport['transactions']->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-slate-400">{{ __('dental.finance.no_transactions') }}</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-xs text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.appointments.time') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.appointments.patient') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.chart.status') }}</th>
                                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('dental.finance.payment_method') }}</th>
                                    <th class="px-4 py-2.5 text-end font-semibold">{{ __('dental.finance.due_amount') }}</th>
                                    <th class="px-4 py-2.5 text-end font-semibold">{{ __('dental.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($closeoutReport['transactions'] as $tx)
                                    @php
                                        $isRefund = (float) $tx->amount < 0 || $tx->entry_type === 'refund';
                                        $mKey = in_array($tx->payment_method, ['cash', 'card', 'bank_transfer', 'digital_wallet'], true) ? $tx->payment_method : 'cash';
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-2.5 tabular-nums text-xs text-slate-500">{{ $tx->paid_at?->format('H:i') }}</td>
                                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ $tx->patient?->name ?: '—' }}</td>
                                        <td class="px-4 py-2.5">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $isRefund ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                                {{ $isRefund ? __('dental.finance.entry_refund') : __('dental.finance.entry_payment') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-xs">{{ __('dental.finance.' . $mKey) }}</td>
                                        <td class="px-4 py-2.5 text-end tabular-nums font-bold {{ $isRefund ? 'text-rose-600' : 'text-emerald-700' }}">
                                            {{ number_format((float) $tx->amount, 2) }} {{ $clinic->currency ?: 'USD' }}
                                        </td>
                                        <td class="px-4 py-2.5 text-end">
                                            @if($tx->creditNote)
                                                <a href="{{ route('dental.credit-notes.pdf', $tx->creditNote) }}" target="_blank" rel="noopener"
                                                   class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                                    {{ __('dental.finance.credit_note_pdf') }}
                                                </a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Standalone New Charge Modal --}}
    @if($showChargeModal)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="createCharge" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.finance.new_charge') }}</h3>
                @if($chargeError)
                    <div class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">{{ $chargeError }}</div>
                @endif
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.patient') }}</label>
                        <input type="text"
                               wire:model.live.debounce.250ms="modalPatientSearch"
                               placeholder="{{ __('dental.appointments.search_patient') }}"
                               class="w-full rounded-xl border-slate-200 text-xs mb-1.5">
                        <select wire:model="chargePatientId" class="w-full rounded-xl border-slate-200 text-sm" required>
                            <option value="">—</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} {{ $p->phone ? '(' . $p->phone . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.charge_preset') }}</label>
                        <select wire:model.live="chargeProcedureId" class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="">—</option>
                            @foreach($procedures as $proc)
                                <option value="{{ $proc->id }}">{{ $proc->localizedName() }} ({{ number_format((float) $proc->default_price, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.charge_description') }}</label>
                        <input type="text" wire:model="chargeDescription" class="w-full rounded-xl border-slate-200 text-sm" required>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.charge_amount') }} ({{ $clinic->currency ?: 'USD' }})</label>
                            <input type="number" step="0.01" min="0.01" wire:model="chargeAmount" class="w-full rounded-xl border-slate-200 text-sm" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.due_date') }}</label>
                            <input type="date" wire:model="chargeDueDate" class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                    </div>
                    @if((float) ($clinic->tax_rate ?? 0) > 0)
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" wire:model="chargeApplyTax" class="rounded border-slate-300 text-primary-600">
                            {{ __('dental.finance.apply_tax', ['rate' => number_format((float) $clinic->tax_rate, 2)]) }}
                        </label>
                    @endif
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.notes') }}</label>
                        <input type="text" wire:model="chargeNotes" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showChargeModal', false)"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                        {{ __('dental.common.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                        {{ __('dental.common.save') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Collect Payment Modal --}}
    @if($collectingInstallmentId)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="confirmCollection" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.finance.collect_payment') }}</h3>
                @if($paymentError)
                    <div class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">{{ $paymentError }}</div>
                @endif
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.due_amount') }} ({{ $clinic->currency ?: 'USD' }})</label>
                        <input type="number" step="0.01" min="0.01" wire:model="collectAmount" class="w-full rounded-xl border-slate-200 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.payment_method') }}</label>
                        <div class="grid grid-cols-4 gap-2">
                            <label class="flex items-center justify-center gap-1 rounded-xl border px-2 py-2 cursor-pointer text-xs font-semibold {{ $collectMethod === 'cash' ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-200 text-slate-600' }}">
                                <input type="radio" wire:model="collectMethod" value="cash" class="sr-only">
                                {{ __('dental.finance.cash') }}
                            </label>
                            <label class="flex items-center justify-center gap-1 rounded-xl border px-2 py-2 cursor-pointer text-xs font-semibold {{ $collectMethod === 'card' ? 'border-primary-500 bg-primary-50 text-primary-800' : 'border-slate-200 text-slate-600' }}">
                                <input type="radio" wire:model="collectMethod" value="card" class="sr-only">
                                {{ __('dental.finance.card') }}
                            </label>
                            <label class="flex items-center justify-center gap-1 rounded-xl border px-2 py-2 cursor-pointer text-xs font-semibold {{ $collectMethod === 'bank_transfer' ? 'border-indigo-500 bg-indigo-50 text-indigo-800' : 'border-slate-200 text-slate-600' }}">
                                <input type="radio" wire:model="collectMethod" value="bank_transfer" class="sr-only">
                                {{ __('dental.finance.bank_transfer') }}
                            </label>
                            <label class="flex items-center justify-center gap-1 rounded-xl border px-2 py-2 cursor-pointer text-xs font-semibold {{ $collectMethod === 'digital_wallet' ? 'border-amber-500 bg-amber-50 text-amber-800' : 'border-slate-200 text-slate-600' }}">
                                <input type="radio" wire:model="collectMethod" value="digital_wallet" class="sr-only">
                                {{ __('dental.finance.digital_wallet') }}
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.notes') }}</label>
                        <input type="text" wire:model="collectNotes" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('collectingInstallmentId', null)"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                        {{ __('dental.common.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                        {{ __('dental.finance.confirm_collect') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Refund Modal --}}
    @if($refundingInstallmentId)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="confirmRefund" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.finance.refund_payment') }}</h3>
                @if($refundError)
                    <div class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">{{ $refundError }}</div>
                @endif
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.refund_amount') }} ({{ $clinic->currency ?: 'USD' }})</label>
                        <input type="number" step="0.01" min="0.01" wire:model="refundAmount" class="w-full rounded-xl border-slate-200 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.payment_method') }}</label>
                        <select wire:model="refundMethod" class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="cash">{{ __('dental.finance.cash') }}</option>
                            <option value="card">{{ __('dental.finance.card') }}</option>
                            <option value="bank_transfer">{{ __('dental.finance.bank_transfer') }}</option>
                            <option value="digital_wallet">{{ __('dental.finance.digital_wallet') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.refund_reason') }}</label>
                        <input type="text" wire:model="refundReason" class="w-full rounded-xl border-slate-200 text-sm" required>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('refundingInstallmentId', null)"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                        {{ __('dental.common.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">
                        {{ __('dental.finance.refund') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Void Charge Modal --}}
    @if($voidingInstallmentId)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="confirmVoid" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.finance.void_charge') }}</h3>
                @if($voidError)
                    <div class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">{{ $voidError }}</div>
                @endif
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.void_reason') }}</label>
                    <input type="text" wire:model="voidReason" class="w-full rounded-xl border-slate-200 text-sm" required>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('voidingInstallmentId', null)"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                        {{ __('dental.common.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">
                        {{ __('dental.finance.void') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- New Lab Order Modal --}}
    @if($showLabModal)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="createLabOrder" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.finance.new_lab_order') }}</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.patient') }}</label>
                        <input type="text"
                               wire:model.live.debounce.250ms="modalPatientSearch"
                               placeholder="{{ __('dental.appointments.search_patient') }}"
                               class="w-full rounded-xl border-slate-200 text-xs mb-1.5">
                        <select wire:model="labPatientId" class="w-full rounded-xl border-slate-200 text-sm" required>
                            <option value="">—</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} {{ $p->phone ? '(' . $p->phone . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.tooth') }} (FDI)</label>
                            <input type="number" wire:model="labToothNumber" placeholder="21" class="w-full rounded-xl border-slate-200 text-sm">
                            @error('labToothNumber') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.shade') }}</label>
                            <input type="text" wire:model="labShade" placeholder="A2" class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.material') }}</label>
                        <input type="text" wire:model="labMaterial" class="w-full rounded-xl border-slate-200 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.lab_name') }}</label>
                        <input type="text" wire:model="labName" class="w-full rounded-xl border-slate-200 text-sm" required>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.lab_whatsapp') }}</label>
                            <input type="text" wire:model="labWhatsapp" placeholder="+9665XXXXXXXX" class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.chart.due_date') }}</label>
                            <input type="date" wire:model="labDueDate" class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.lab_cost') }}</label>
                        <input type="number" step="0.01" min="0" wire:model="labCost" placeholder="0.00" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showLabModal', false)"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                        {{ __('dental.common.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                        {{ __('dental.common.save') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- New Clinic Expense Modal --}}
    @if($showExpenseModal)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="createExpense" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.finance.add_expense') }}</h3>
                <div class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.expense_category') }}</label>
                            <select wire:model="expenseCategory" class="w-full rounded-xl border-slate-200 text-sm" required>
                                @foreach(\App\Models\Dental\DentalExpense::CATEGORIES as $cat)
                                    <option value="{{ $cat }}">{{ __('dental.finance.expense_categories.' . $cat) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.expense_date') }}</label>
                            <input type="date" wire:model="expenseDate" class="w-full rounded-xl border-slate-200 text-sm" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.description') }}</label>
                        <input type="text" wire:model="expenseDescription" class="w-full rounded-xl border-slate-200 text-sm" required>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.due_amount') }}</label>
                            <input type="number" step="0.01" min="0.01" wire:model="expenseAmount" class="w-full rounded-xl border-slate-200 text-sm" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.payment_method') }}</label>
                            <select wire:model="expenseMethod" class="w-full rounded-xl border-slate-200 text-sm" required>
                                <option value="cash">{{ __('dental.finance.cash') }}</option>
                                <option value="card">{{ __('dental.finance.card') }}</option>
                                <option value="bank_transfer">{{ __('dental.finance.bank_transfer') }}</option>
                                <option value="digital_wallet">{{ __('dental.finance.digital_wallet') }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.finance.vendor') }}</label>
                        <input type="text" wire:model="expenseVendor" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showExpenseModal', false)"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                        {{ __('dental.common.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold">
                        {{ __('dental.common.save') }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
