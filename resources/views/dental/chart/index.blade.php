@extends('layouts.dental')

@section('title', __('dental.chart.title'))
@section('header', __('dental.chart.title'))

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-bold text-slate-900">{{ __('dental.chart.select_patient') }}</h2>
        <a href="{{ route('dental.procedures.index') }}"
           class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
            {{ __('dental.nav.settings') }}
        </a>
    </div>

    <form method="GET" action="{{ route('dental.chart.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text"
               name="q"
               value="{{ $search ?? '' }}"
               placeholder="{{ __('dental.patients.search_placeholder') }}"
               class="flex-1 min-w-[220px] rounded-xl border-slate-200 text-sm">
        <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
            {{ __('dental.patients.search_btn') }}
        </button>
    </form>

    @if($patients->isEmpty())
        <div class="py-10 text-center space-y-3">
            <p class="text-sm text-slate-400">{{ __('dental.patients.no_patients') }}</p>
            <a href="{{ route('dental.patients.index') }}" class="inline-flex px-4 py-2 rounded-xl bg-primary-600 text-white text-sm font-semibold">
                + {{ __('dental.patients.add_patient') }}
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($patients as $p)
                <a href="{{ route('dental.chart.show', $p) }}"
                   class="p-4 rounded-xl border border-slate-200 hover:border-primary-400 hover:bg-primary-50/40 transition flex items-center justify-between">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $p->name }}</p>
                        <p class="text-xs text-slate-500">{{ $p->phone ?: '—' }}</p>
                    </div>
                    <span class="text-primary-600 font-bold text-sm">→</span>
                </a>
            @endforeach
        </div>

        @if($patients->hasPages())
            <div class="pt-3 border-t border-slate-100">
                {{ $patients->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
