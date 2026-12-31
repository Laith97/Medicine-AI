@extends('layouts.dental')

@section('title', __('dental.analytics.title'))
@section('header', __('dental.analytics.title'))

@section('content')
@php
    $cards = [
        ['label' => __('dental.analytics.revenue'), 'value' => number_format($summary['revenue'], 2), 'tone' => 'text-emerald-700'],
        ['label' => __('dental.analytics.outstanding'), 'value' => number_format($summary['outstanding'], 2), 'tone' => 'text-amber-600'],
        ['label' => __('dental.analytics.treatments_completed'), 'value' => number_format($summary['treatments_completed']), 'tone' => 'text-slate-900'],
        ['label' => __('dental.analytics.new_patients'), 'value' => number_format($summary['new_patients']), 'tone' => 'text-slate-900'],
        ['label' => __('dental.analytics.no_show_rate'), 'value' => number_format($summary['no_show_rate'], 1).'%', 'tone' => 'text-rose-600'],
        ['label' => __('dental.analytics.lab_orders_open'), 'value' => number_format($summary['lab_orders_open']), 'tone' => 'text-slate-900'],
    ];
    $ranges = [7 => __('dental.analytics.range_7'), 30 => __('dental.analytics.range_30'), 90 => __('dental.analytics.range_90')];
    $netProfit = (float) ($summary['net_profit'] ?? $summary['revenue']);
    $isCustomRange = ! empty($isCustom);
    $exportFrom = $from->toDateString();
    $exportTo = $to->copy()->subDay()->toDateString();
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1">
                @foreach($ranges as $days => $label)
                    <a href="{{ route('dental.analytics.index', ['range' => $days]) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ (! $isCustomRange && $range === $days) ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('dental.analytics.index') }}" class="flex flex-wrap items-center gap-1.5 bg-white border border-slate-200 rounded-xl p-1.5">
                <label class="text-xs font-semibold text-slate-500 ms-1">{{ __('dental.analytics.custom_range') }}</label>
                <input type="date" name="from" value="{{ $customFrom ?? $exportFrom }}" class="rounded-lg border-slate-200 text-xs py-1 px-2">
                <input type="date" name="to" value="{{ $customTo ?? $exportTo }}" class="rounded-lg border-slate-200 text-xs py-1 px-2">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                    {{ __('dental.analytics.apply_range') }}
                </button>
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <p class="text-xs text-slate-500">{{ $exportFrom }} — {{ $exportTo }}</p>
            <a href="{{ route('dental.finance.export', ['type' => 'pnl', 'from' => $exportFrom, 'to' => $exportTo]) }}"
               class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                {{ __('dental.finance.export_pnl') }}
            </a>
            <a href="{{ route('dental.finance.export', ['type' => 'doctors', 'from' => $exportFrom, 'to' => $exportTo]) }}"
               class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                {{ __('dental.analytics.export_doctors') }}
            </a>
        </div>
    </div>

    {{-- Metric Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($cards as $card)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs text-slate-500">{{ $card['label'] }}</p>
                <p class="text-2xl font-bold mt-1 tabular-nums {{ $card['tone'] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Clinic P&L Summary --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.analytics.pnl_title') }}</h2>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-3.5">
                <p class="text-[11px] font-medium text-emerald-700">{{ __('dental.analytics.revenue') }}</p>
                <p class="text-lg font-bold text-emerald-800 mt-1 tabular-nums">{{ number_format((float) $summary['revenue'], 2) }}</p>
            </div>
            <div class="rounded-xl bg-indigo-50 border border-indigo-100 p-3.5">
                <p class="text-[11px] font-medium text-indigo-700">{{ __('dental.analytics.lab_costs') }}</p>
                <p class="text-lg font-bold text-indigo-800 mt-1 tabular-nums">{{ number_format((float) ($summary['lab_costs_total'] ?? 0), 2) }}</p>
            </div>
            <div class="rounded-xl bg-amber-50 border border-amber-100 p-3.5">
                <p class="text-[11px] font-medium text-amber-700">{{ __('dental.analytics.expenses') }}</p>
                <p class="text-lg font-bold text-amber-800 mt-1 tabular-nums">{{ number_format((float) ($summary['expenses_total'] ?? 0), 2) }}</p>
            </div>
            <div class="rounded-xl {{ $netProfit >= 0 ? 'bg-slate-900 text-white' : 'bg-rose-50 border border-rose-200 text-rose-800' }} p-3.5">
                <p class="text-[11px] font-medium {{ $netProfit >= 0 ? 'text-slate-300' : 'text-rose-700' }}">{{ __('dental.analytics.net_profit') }}</p>
                <p class="text-lg font-bold mt-1 tabular-nums">{{ number_format($netProfit, 2) }}</p>
            </div>
        </div>
    </div>

    {{-- Per-Doctor Performance --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.analytics.doctor_performance') }}</h2>
        </div>
        @if(empty($summary['doctor_performance']))
            <div class="px-5 py-10 text-center text-sm text-slate-400">{{ __('dental.analytics.no_data') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.doctor') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.staff.role') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.appointments_completed') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.statuses.no_show') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.treatments_completed') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.production') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.collections') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.commission_rate') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.commission') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.acceptance_rate') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($summary['doctor_performance'] as $doc)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-slate-900">
                                    {{ $doc['doctor_name'] }}
                                    @if(! $doc['is_active'])
                                        <span class="ms-1 text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">{{ __('dental.staff.inactive') }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ __('dental.staff.role_' . ($doc['role'] ?? 'owner')) }}</td>
                                <td class="px-5 py-3 tabular-nums text-slate-700">{{ number_format($doc['appointments_completed']) }} / {{ number_format($doc['appointments_total']) }}</td>
                                <td class="px-5 py-3 tabular-nums text-rose-600">{{ number_format($doc['no_shows']) }}</td>
                                <td class="px-5 py-3 tabular-nums text-slate-700">{{ number_format($doc['procedures_completed']) }}</td>
                                <td class="px-5 py-3 tabular-nums font-bold text-slate-900">{{ number_format($doc['production_value'], 2) }}</td>
                                <td class="px-5 py-3 tabular-nums font-semibold text-emerald-700">{{ number_format((float) ($doc['collections_value'] ?? 0), 2) }}</td>
                                <td class="px-5 py-3 tabular-nums text-slate-700">{{ number_format((float) ($doc['commission_rate'] ?? 0), 1) }}%</td>
                                <td class="px-5 py-3 tabular-nums font-bold text-primary-700">{{ number_format((float) ($doc['commission_value'] ?? 0), 2) }}</td>
                                <td class="px-5 py-3 tabular-nums text-emerald-700 font-semibold">
                                    {{ number_format($doc['acceptance_rate'], 1) }}%
                                    <span class="text-[11px] font-normal text-slate-400">({{ $doc['plans_accepted'] }}/{{ $doc['plans_created'] }})</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Appointment Status Breakdown --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">{{ __('dental.analytics.appointments_title') }}</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($summary['appointment_counts'] as $status => $count)
                    <div class="px-5 py-3 flex items-center justify-between text-sm">
                        <span class="text-slate-600">{{ __('dental.statuses.'.$status) }}</span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ number_format($count) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Top Procedures --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">{{ __('dental.analytics.top_procedures') }}</h2>
            </div>
            @if(empty($summary['top_procedures']))
                <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.analytics.no_data') }}</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.procedure') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.count') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.analytics.revenue_column') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($summary['top_procedures'] as $row)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                                    <td class="px-5 py-3 tabular-nums text-slate-700">{{ number_format($row['count']) }}</td>
                                    <td class="px-5 py-3 tabular-nums font-semibold text-slate-900">{{ number_format($row['revenue'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
