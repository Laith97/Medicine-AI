@extends('layouts.dental')

@section('title', __('dental.chart.title') . ' — ' . $patient->name)
@section('header', __('dental.chart.title') . ' — ' . $patient->name)

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('dental.patients.show', $patient) }}"
               class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                ← {{ __('dental.patients.open_profile') }}
            </a>
            <a href="{{ route('dental.procedures.index') }}"
               class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                {{ __('dental.nav.settings') }}
            </a>
        </div>
        <select onchange="if(this.value) window.location.href=this.value;"
                class="rounded-xl border-slate-200 bg-white text-xs font-medium py-1.5 px-3">
            @foreach($patients as $p)
                <option value="{{ route('dental.chart.show', $p) }}" @selected($p->id === $patient->id)>
                    {{ $p->name }} {{ $p->phone ? '(' . $p->phone . ')' : '' }}
                </option>
            @endforeach
        </select>
    </div>

    <script type="application/json" id="dental-chart-initial-state">
        @json(['initialState' => $initialState])
    </script>
    <div data-dental-component="fdi-chart" data-props-id="dental-chart-initial-state"></div>
</div>
@endsection
