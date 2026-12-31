@extends('layouts.dental')

@section('title', __('dental.operations.title'))
@section('header', __('dental.operations.title'))

@section('content')
<div class="space-y-6">
    {{-- Tabs --}}
    <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shadow-sm">
        <a href="{{ route('dental.operations.index', ['tab' => 'inventory']) }}"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $tab === 'inventory' ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            {{ __('dental.operations.tab_inventory') }}
        </a>
        <a href="{{ route('dental.operations.index', ['tab' => 'sterilization']) }}"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $tab === 'sterilization' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            {{ __('dental.operations.tab_sterilization') }}
        </a>
    </div>

    @if($tab === 'inventory')
        {{-- Inventory KPIs --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500">{{ __('dental.operations.total_items') }}</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ $inventoryKpis['total_items'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500">{{ __('dental.operations.low_stock') }}</p>
                <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ $inventoryKpis['low_stock_count'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500">{{ __('dental.operations.expiring_soon') }}</p>
                <p class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ $inventoryKpis['expiring_count'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500">{{ __('dental.operations.stock_value') }}</p>
                <p class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ number_format($inventoryKpis['inventory_value'], 2) }}</p>
            </div>
        </div>

        {{-- Add Inventory Item --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.operations.add_item') }}</h2>
            <form method="POST" action="{{ route('dental.operations.inventory.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-xs">
                @csrf
                <input type="text" name="name" placeholder="{{ __('dental.operations.item_name') }}" required class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
                <input type="text" name="sku" placeholder="{{ __('dental.operations.sku') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                <select name="category" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                    @foreach(\App\Models\Dental\DentalInventoryItem::CATEGORIES as $cat)
                        <option value="{{ $cat }}">{{ __('dental.operations.categories.' . $cat) }}</option>
                    @endforeach
                </select>
                <select name="unit" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                    @foreach(\App\Models\Dental\DentalInventoryItem::UNITS as $unit)
                        <option value="{{ $unit }}">{{ __('dental.operations.units.' . $unit) }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" min="0" name="quantity" value="0" placeholder="{{ __('dental.operations.quantity_short') }}" required class="sm:col-span-1 rounded-xl border-slate-200 text-xs">
                <input type="number" step="0.01" min="0" name="reorder_level" value="5" placeholder="{{ __('dental.operations.reorder_min') }}" required class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                <input type="number" step="0.01" min="0" name="unit_cost" value="0" placeholder="{{ __('dental.operations.unit_cost') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                <input type="text" name="supplier" placeholder="{{ __('dental.operations.supplier') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
                <input type="text" name="lot_number" placeholder="{{ __('dental.operations.lot_number') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                <input type="date" name="expires_at" class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
                <button type="submit" class="sm:col-span-2 px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-semibold">
                    + {{ __('dental.common.save') }}
                </button>
            </form>
        </div>

        {{-- Inventory Table --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-2 bg-slate-50/60">
                <form method="GET" action="{{ route('dental.operations.index') }}" class="flex flex-wrap items-center gap-2 w-full">
                    <input type="hidden" name="tab" value="inventory">
                    <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('dental.common.search') }}" class="rounded-xl border-slate-200 text-xs flex-1 min-w-[180px]">
                    <select name="category" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs">
                        <option value="all">{{ __('dental.finance.expense_category') }}</option>
                        @foreach(\App\Models\Dental\DentalInventoryItem::CATEGORIES as $cat)
                            <option value="{{ $cat }}" @selected($category === $cat)>{{ __('dental.operations.categories.' . $cat) }}</option>
                        @endforeach
                    </select>
                    <select name="alert" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs">
                        <option value="all" @selected($alert === 'all')>{{ __('dental.finance.all_statuses') }}</option>
                        <option value="low_stock" @selected($alert === 'low_stock')>{{ __('dental.operations.low_stock') }}</option>
                        <option value="expiring" @selected($alert === 'expiring')>{{ __('dental.operations.expiring_soon') }}</option>
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold">{{ __('dental.common.search') }}</button>
                </form>
            </div>

            @if($items->isEmpty())
                <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.operations.empty_inventory') }}</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.operations.item_name') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.finance.expense_category') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.operations.quantity') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.operations.expires_at') }}</th>
                                <th class="px-4 py-3 text-end font-semibold">{{ __('dental.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-900">{{ $item->name }}</p>
                                        <p class="text-[11px] text-slate-500">
                                            {{ $item->sku ?: '—' }} @if($item->lot_number) • {{ __('dental.operations.lot_number') }}: {{ $item->lot_number }} @endif
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ __('dental.operations.categories.' . $item->category) }}</td>
                                    <td class="px-4 py-3 tabular-nums">
                                        <span class="font-bold {{ $item->isLowStock() ? 'text-amber-700' : 'text-slate-900' }}">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }}</span>
                                        <span class="text-xs text-slate-400">{{ __('dental.operations.units.' . $item->unit) }}</span>
                                        @if($item->isLowStock())
                                            <span class="ms-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">{{ __('dental.operations.low_stock') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs tabular-nums {{ $item->isExpiringSoon() ? 'text-rose-700 font-bold' : 'text-slate-600' }}">
                                        {{ $item->expires_at?->format('Y-m-d') ?: '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('dental.operations.inventory.adjust', $item) }}">
                                                @csrf
                                                <input type="hidden" name="delta" value="1">
                                                <button type="submit" class="px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold">+1</button>
                                            </form>
                                            <form method="POST" action="{{ route('dental.operations.inventory.adjust', $item) }}">
                                                @csrf
                                                <input type="hidden" name="delta" value="-1">
                                                <button type="submit" class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-bold">-1</button>
                                            </form>
                                            <form method="POST" action="{{ route('dental.operations.inventory.destroy', $item) }}" onsubmit="return confirm('{{ __('dental.operations.delete_confirm') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">{{ __('dental.common.delete') }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($items->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">{{ $items->links() }}</div>
                @endif
            @endif
        </div>
    @else
        {{-- Sterilization KPIs --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500">{{ __('dental.operations.cycles_today') }}</p>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ $sterilizationKpis['cycles_today'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500">{{ __('dental.operations.failed_30d') }}</p>
                <p class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ $sterilizationKpis['failed_30d'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500">{{ __('dental.operations.pending_bio') }}</p>
                <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ $sterilizationKpis['pending_bio'] }}</p>
            </div>
        </div>

        {{-- Log Autoclave Cycle --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900">{{ __('dental.operations.log_cycle') }}</h2>
                <a href="{{ route('dental.operations.sterilization.pdf') }}" target="_blank" rel="noopener"
                   class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold">
                    {{ __('dental.operations.export_log_pdf') }}
                </a>
            </div>
            <form method="POST" action="{{ route('dental.operations.sterilization.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-xs">
                @csrf
                <input type="text" name="autoclave_name" placeholder="{{ __('dental.operations.autoclave_placeholder') }}" required class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
                <input type="text" name="cycle_number" placeholder="{{ __('dental.operations.cycle_placeholder') }}" required class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                <select name="cycle_type" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                    @foreach(\App\Models\Dental\DentalSterilizationLog::CYCLE_TYPES as $ct)
                        <option value="{{ $ct }}">{{ __('dental.operations.cycle_types.' . $ct) }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.1" name="temperature_c" value="134.0" required class="sm:col-span-1 rounded-xl border-slate-200 text-xs" title="°C">
                <input type="number" step="0.01" name="pressure_bar" value="2.10" required class="sm:col-span-1 rounded-xl border-slate-200 text-xs" title="bar">
                <input type="number" name="duration_minutes" value="18" required class="sm:col-span-1 rounded-xl border-slate-200 text-xs" title="min">
                <select name="chemical_indicator" class="sm:col-span-1 rounded-xl border-slate-200 text-xs">
                    <option value="pass">{{ __('dental.operations.chem_pass') }}</option>
                    <option value="fail">{{ __('dental.operations.chem_fail') }}</option>
                </select>
                <select name="biological_indicator" class="sm:col-span-1 rounded-xl border-slate-200 text-xs">
                    <option value="pending">{{ __('dental.operations.bio_pending') }}</option>
                    <option value="pass">{{ __('dental.operations.bio_pass') }}</option>
                    <option value="fail">{{ __('dental.operations.bio_fail') }}</option>
                    <option value="na">{{ __('dental.operations.bio_na') }}</option>
                </select>
                <input type="text" name="load_contents" placeholder="{{ __('dental.operations.load_contents') }}" required class="sm:col-span-10 rounded-xl border-slate-200 text-xs">
                <button type="submit" class="sm:col-span-2 px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-semibold">
                    {{ __('dental.common.save') }}
                </button>
            </form>
        </div>

        {{-- Sterilization History --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if($sterilizationLogs->isEmpty())
                <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.operations.empty_sterilization') }}</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.appointments.date') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.operations.autoclave_cycle') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.operations.load_contents') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.operations.chem_bio') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('dental.chart.status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($sterilizationLogs as $log)
                                @php
                                    $stClass = match($log->status) {
                                        'passed' => 'bg-emerald-100 text-emerald-800',
                                        'quarantined' => 'bg-rose-600 text-white',
                                        default => 'bg-rose-100 text-rose-800',
                                    };
                                    $bioKey = 'dental.operations.bio_' . $log->biological_indicator;
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-xs tabular-nums text-slate-600">{{ $log->sterilized_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-900 text-xs">{{ $log->autoclave_name }} — {{ $log->cycle_number }}</p>
                                        <p class="text-[11px] text-slate-500">{{ __('dental.operations.cycle_types.' . $log->cycle_type) }} • {{ $log->temperature_c }}°C • {{ $log->pressure_bar }} bar • {{ $log->duration_minutes }} min</p>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-700">{{ $log->load_contents }}</td>
                                    <td class="px-4 py-3 text-xs">
                                        <span class="font-semibold uppercase {{ $log->chemical_indicator === 'pass' ? 'text-emerald-700' : 'text-rose-700' }}">{{ __('dental.operations.' . ($log->chemical_indicator === 'pass' ? 'chem_pass' : 'chem_fail')) }}</span>
                                        <form method="POST" action="{{ route('dental.operations.sterilization.bio', $log) }}" class="inline-block ms-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="biological_indicator" onchange="this.form.submit()" class="rounded border-slate-200 text-[11px] py-0.5">
                                                @foreach(\App\Models\Dental\DentalSterilizationLog::BIO_RESULTS as $br)
                                                    <option value="{{ $br }}" @selected($log->biological_indicator === $br)>{{ __('dental.operations.bio_' . $br) }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $stClass }}">{{ __('dental.operations.statuses.' . $log->status) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($sterilizationLogs->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">{{ $sterilizationLogs->links() }}</div>
                @endif
            @endif
        </div>
    @endif
</div>
@endsection
