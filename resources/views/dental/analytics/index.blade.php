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
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1">
            @foreach($ranges as $days => $label)
                <a href="{{ route('dental.analytics.index', ['range' => $days]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $range === $days ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <p class="text-xs text-slate-500">{{ $from->format('Y-m-d') }} — {{ $to->copy()->subDay()->format('Y-m-d') }}</p>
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
