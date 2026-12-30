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

    {{-- Tabs --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shadow-sm">
            <button type="button" wire:click="$set('activeTab', 'payments')"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $activeTab === 'payments' ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                {{ __('dental.finance.tab_payments') }}
            </button>
            <button type="button" wire:click="$set('activeTab', 'labs')"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $activeTab === 'labs' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                {{ __('dental.finance.tab_labs') }}
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dental.procedures.index') }}"
               class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                {{ __('dental.nav.settings') }}
            </a>
            <button type="button" wire:click="$set('showLabModal', true)"
                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                + {{ __('dental.finance.new_lab_order') }}
            </button>
        </div>
    </div>

    {{-- Payments & Installments Tab --}}
    @if($activeTab === 'payments')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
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
                                    $statusStyle = match($inst->status) {
                                        'paid' => 'bg-emerald-100 text-emerald-800',
                                        'partial' => 'bg-primary-100 text-primary-800',
                                        default => $inst->is_overdue ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-4 py-3.5">
                                        <p class="font-bold text-slate-900">{{ $inst->patient?->name }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ __('dental.finance.installment_label', ['num' => $inst->installment_number, 'total' => $inst->total_installments]) }}
                                            @if($inst->due_date) • {{ $inst->due_date->format('Y-m-d') }} @endif
                                        </p>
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
                                            {{ __('dental.installment_statuses.' . ($inst->is_overdue ? 'overdue' : $inst->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            @if($inst->remaining_amount > 0)
                                                <button type="button" wire:click="openCollectModal({{ $inst->id }})"
                                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                                    {{ __('dental.finance.collect_payment') }}
                                                </button>
                                            @endif
                                            @if((float) $inst->paid_amount > 0)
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
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @else
        {{-- Lab Orders Tab --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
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
                        <div class="p-4 sm:px-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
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
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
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
            @endif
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
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center justify-center gap-2 rounded-xl border px-3 py-2 cursor-pointer text-sm font-semibold {{ $collectMethod === 'cash' ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-200 text-slate-600' }}">
                                <input type="radio" wire:model="collectMethod" value="cash" class="sr-only">
                                {{ __('dental.finance.cash') }}
                            </label>
                            <label class="flex items-center justify-center gap-2 rounded-xl border px-3 py-2 cursor-pointer text-sm font-semibold {{ $collectMethod === 'card' ? 'border-primary-500 bg-primary-50 text-primary-800' : 'border-slate-200 text-slate-600' }}">
                                <input type="radio" wire:model="collectMethod" value="card" class="sr-only">
                                {{ __('dental.finance.card') }}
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

    {{-- New Lab Order Modal --}}
    @if($showLabModal)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="createLabOrder" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.finance.new_lab_order') }}</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.patient') }}</label>
                        <select wire:model="labPatientId" class="w-full rounded-xl border-slate-200 text-sm" required>
                            <option value="">—</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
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
</div>
