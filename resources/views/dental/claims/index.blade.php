@extends('layouts.dental')

@section('title', __('dental.claims.title'))
@section('header', __('dental.claims.title'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dental.finance.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
            ← {{ __('dental.nav.finance') }}
        </a>
        <a href="{{ route('dental.finance.export', ['type' => 'claims']) }}" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
            {{ __('dental.finance.export_csv') }}
        </a>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">{{ __('dental.claims.billed') }}</p>
            <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($kpis['billed'], 2) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">{{ __('dental.claims.covered') }}</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ number_format($kpis['covered'], 2) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">{{ __('dental.claims.pending') }}</p>
            <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ $kpis['pending'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">{{ __('dental.claims.denied') }}</p>
            <p class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ $kpis['denied'] }}</p>
        </div>
    </div>

    {{-- Insurance Payer Plans --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.claims.payer_plans_title') }}</h2>
        </div>
        <form method="POST" action="{{ route('dental.claims.payer-plans.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-xs">
            @csrf
            <input type="text" name="name" placeholder="{{ __('dental.claims.payer_plan_name') }}" required class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
            <input type="text" name="payer_code" placeholder="{{ __('dental.claims.payer_code') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <input type="number" step="0.01" min="0" max="100" name="default_coverage_pct" value="80" placeholder="{{ __('dental.claims.default_coverage_pct') }}" required class="sm:col-span-2 rounded-xl border-slate-200 text-xs" title="{{ __('dental.claims.default_coverage_pct') }}">
            <input type="number" step="0.01" min="0" name="annual_max_limit" placeholder="{{ __('dental.claims.annual_max_limit') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <input type="text" name="notes" placeholder="{{ __('dental.chart.notes') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <button type="submit" class="sm:col-span-1 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold">+</button>
        </form>
        @error('name')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @if($payerPlans->isEmpty())
            <p class="text-xs text-slate-400">{{ __('dental.claims.no_payer_plans') }}</p>
        @else
            <div class="flex flex-wrap gap-2">
                @foreach($payerPlans as $pp)
                    <div class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs">
                        <span class="font-bold text-slate-900">{{ $pp->name }}</span>
                        <span class="text-slate-500">{{ number_format((float) $pp->default_coverage_pct, 0) }}%</span>
                        @if($pp->annual_max_limit !== null)
                            <span class="text-slate-500">• {{ number_format((float) $pp->annual_max_limit, 2) }}</span>
                        @endif
                        <form method="POST" action="{{ route('dental.claims.payer-plans.destroy', $pp) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:text-rose-800 font-bold">×</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Create Claim --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.claims.new_claim') }}</h2>
        <form method="GET" action="{{ route('dental.claims.index') }}" class="flex flex-wrap items-center gap-2 text-xs pb-2 border-b border-slate-100">
            <input type="text" name="patient_q" value="{{ $patientQuery }}" placeholder="{{ __('dental.claims.patient_search') }}" class="rounded-xl border-slate-200 text-xs flex-1 min-w-[180px]">
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">{{ __('dental.common.search') }}</button>
        </form>
        <form method="POST" action="{{ route('dental.claims.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-xs">
            @csrf
            <select name="patient_id" required class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
                <option value="">{{ __('dental.appointments.patient') }}</option>
                @foreach($patients as $p)
                    <option value="{{ $p->id }}" @selected((int) old('patient_id') === (int) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <select name="treatment_plan_id" class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
                <option value="">{{ __('dental.print_plan.title') }} ({{ __('dental.common.optional') }})</option>
                @foreach($plans as $pl)
                    <option value="{{ $pl->id }}">{{ $pl->patient?->name }} — {{ $pl->option_label ?: $pl->title }} ({{ number_format((float) $pl->net_amount, 2) }})</option>
                @endforeach
            </select>
            <select name="payer_plan_id" class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
                <option value="">{{ __('dental.claims.select_payer_plan') }}</option>
                @foreach($payerPlans as $pp)
                    <option value="{{ $pp->id }}">{{ $pp->name }} ({{ number_format((float) $pp->default_coverage_pct, 0) }}%)</option>
                @endforeach
            </select>
            <input type="text" name="payer_name" placeholder="{{ __('dental.claims.payer_name') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-xs">
            <input type="text" name="policy_number" placeholder="{{ __('dental.claims.policy_number') }}" required class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <input type="text" name="member_id" placeholder="{{ __('dental.claims.member_id') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <input type="text" name="pre_auth_number" placeholder="{{ __('dental.claims.pre_auth_number') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <select name="pre_auth_status" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
                @foreach(\App\Models\Dental\DentalInsuranceClaim::PRE_AUTH_STATUSES as $pas)
                    <option value="{{ $pas }}">{{ __('dental.claims.pre_auth_statuses.' . $pas) }}</option>
                @endforeach
            </select>
            <input type="number" step="0.01" min="0" name="covered_amount" placeholder="{{ __('dental.claims.covered') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <input type="number" step="0.01" min="0" name="coverage_limit" placeholder="{{ __('dental.claims.coverage_limit') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <input type="number" step="0.01" min="0" max="100" name="coinsurance_pct" placeholder="{{ __('dental.claims.coinsurance_pct') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-xs">
            <input type="text" name="notes" placeholder="{{ __('dental.chart.notes') }}" class="sm:col-span-4 rounded-xl border-slate-200 text-xs">
            <button type="submit" class="sm:col-span-2 px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-semibold">
                + {{ __('dental.common.save') }}
            </button>
        </form>

        {{-- Paginated patient & plan selectors --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-[11px] text-slate-500">
            <div>
                {{ $patients->links() }}
            </div>
            <div>
                {{ $plans->links() }}
            </div>
        </div>
    </div>

    {{-- Claims Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 bg-slate-50/50">
            <form method="GET" action="{{ route('dental.claims.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('dental.common.search') }}" class="rounded-xl border-slate-200 text-xs flex-1 min-w-[180px]">
                <select name="status" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs">
                    <option value="all">{{ __('dental.finance.all_statuses') }}</option>
                    @foreach(\App\Models\Dental\DentalInsuranceClaim::STATUSES as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ __('dental.claims.statuses.' . $st) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white font-semibold">{{ __('dental.common.search') }}</button>
            </form>
        </div>

        @if($claims->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.claims.empty') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('dental.claims.claim_and_payer') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('dental.appointments.patient') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('dental.claims.billed') }} / {{ __('dental.claims.covered') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('dental.claims.pre_auth_title') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('dental.chart.status') }}</th>
                            <th class="px-4 py-3 text-end font-semibold">{{ __('dental.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($claims as $claim)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-bold font-mono text-xs text-slate-900">{{ $claim->claim_number }}</p>
                                    <p class="text-[11px] text-slate-500">
                                        {{ $claim->payer_name }} • {{ $claim->policy_number }}
                                        @if($claim->payerPlan) • {{ $claim->payerPlan->name }} @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $claim->patient?->name }}</td>
                                <td class="px-4 py-3 text-xs tabular-nums">
                                    <span class="font-bold text-slate-900">{{ number_format((float) $claim->billed_amount, 2) }}</span>
                                    / <span class="font-semibold text-emerald-700">{{ number_format((float) $claim->covered_amount, 2) }}</span>
                                    <span class="block text-[11px] text-slate-500">{{ __('dental.claims.patient_portion') }}: {{ number_format((float) $claim->patient_portion, 2) }}</span>
                                    @if($claim->coverage_limit !== null)
                                        <span class="block text-[11px] text-slate-400">{{ __('dental.claims.coverage_limit') }}: {{ number_format((float) $claim->coverage_limit, 2) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('dental.claims.pre-auth', $claim) }}" class="space-y-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="pre_auth_status" onchange="this.form.submit()" class="rounded-lg border-slate-200 text-[11px] py-0.5">
                                            @foreach(\App\Models\Dental\DentalInsuranceClaim::PRE_AUTH_STATUSES as $pas)
                                                <option value="{{ $pas }}" @selected(($claim->pre_auth_status ?? 'not_required') === $pas)>{{ __('dental.claims.pre_auth_statuses.' . $pas) }}</option>
                                            @endforeach
                                        </select>
                                        @if($claim->pre_auth_number)
                                            <span class="block text-[10px] font-mono text-slate-500">{{ $claim->pre_auth_number }}</span>
                                        @endif
                                    </form>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('dental.claims.status', $claim) }}" class="flex items-center gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" class="rounded-lg border-slate-200 text-xs py-1">
                                            @foreach(\App\Models\Dental\DentalInsuranceClaim::STATUSES as $st)
                                                <option value="{{ $st }}" @selected($claim->status === $st)>{{ __('dental.claims.statuses.' . $st) }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('dental.claims.pdf', $claim) }}" target="_blank" rel="noopener"
                                           class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-semibold">PDF</a>
                                        @if($claim->status === 'draft')
                                            <form method="POST" action="{{ route('dental.claims.destroy', $claim) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">{{ __('dental.common.delete') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($claims->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $claims->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
