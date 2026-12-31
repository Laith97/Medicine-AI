@extends('layouts.dental')

@section('title', __('dental.specialty_sheets.title') . ' — ' . $patient->name)
@section('header', __('dental.specialty_sheets.title') . ' — ' . $patient->name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('dental.patients.show', $patient) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                ← {{ __('dental.patients.open_profile') }}
            </a>
            <a href="{{ route('dental.chart.show', $patient) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                {{ __('dental.patients.open_chart') }}
            </a>
        </div>

        <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1">
            @foreach(['all', 'endo', 'implant', 'ortho'] as $tab)
                <a href="{{ route('dental.specialty-sheets.index', ['patient' => $patient->id, 'type' => $tab]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $typeFilter === $tab ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ __('dental.specialty_sheets.type_' . $tab) }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Create Specialty Sheet Cards --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Endodontics --}}
        <details class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4" {{ $typeFilter === 'endo' ? 'open' : '' }}>
            <summary class="cursor-pointer text-sm font-bold text-slate-900">+ {{ __('dental.specialty_sheets.type_endo') }}</summary>
            <form method="POST" action="{{ route('dental.specialty-sheets.store', $patient) }}" class="mt-3 space-y-2.5 text-xs">
                @csrf
                <input type="hidden" name="sheet_type" value="endo">
                <input type="text" name="title" placeholder="{{ __('dental.specialty_sheets.sheet_title') }}" required class="w-full rounded-xl border-slate-200 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="tooth_number" placeholder="{{ __('dental.chart.tooth') }} (FDI)" class="rounded-xl border-slate-200 text-xs">
                    <input type="date" name="performed_at" value="{{ today()->toDateString() }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <input type="text" name="data[pulpal_diagnosis]" placeholder="{{ __('dental.specialty_sheets.endo_diagnosis') }}" class="w-full rounded-xl border-slate-200 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="data[cold_test]" placeholder="{{ __('dental.specialty_sheets.cold_test') }}" class="rounded-xl border-slate-200 text-xs">
                    <input type="text" name="data[percussion]" placeholder="{{ __('dental.specialty_sheets.percussion') }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <input type="text" name="data[canals_working_length]" placeholder="{{ __('dental.specialty_sheets.canals_working_length') }}" class="w-full rounded-xl border-slate-200 text-xs">
                <input type="text" name="data[file_sizes]" placeholder="{{ __('dental.specialty_sheets.file_sizes') }}" class="w-full rounded-xl border-slate-200 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="data[irrigant]" placeholder="{{ __('dental.specialty_sheets.irrigant') }}" class="rounded-xl border-slate-200 text-xs">
                    <input type="text" name="data[sealer]" placeholder="{{ __('dental.specialty_sheets.sealer') }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <textarea name="notes" rows="2" placeholder="{{ __('dental.chart.notes') }}" class="w-full rounded-xl border-slate-200 text-xs"></textarea>
                <button type="submit" class="w-full py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-semibold">{{ __('dental.common.save') }}</button>
            </form>
        </details>

        {{-- Implantology --}}
        <details class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4" {{ $typeFilter === 'implant' ? 'open' : '' }}>
            <summary class="cursor-pointer text-sm font-bold text-slate-900">+ {{ __('dental.specialty_sheets.type_implant') }}</summary>
            <form method="POST" action="{{ route('dental.specialty-sheets.store', $patient) }}" class="mt-3 space-y-2.5 text-xs">
                @csrf
                <input type="hidden" name="sheet_type" value="implant">
                <input type="text" name="title" placeholder="{{ __('dental.specialty_sheets.sheet_title') }}" required class="w-full rounded-xl border-slate-200 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="tooth_number" placeholder="{{ __('dental.chart.tooth') }} (FDI)" class="rounded-xl border-slate-200 text-xs">
                    <input type="date" name="performed_at" value="{{ today()->toDateString() }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <input type="text" name="data[system_brand]" placeholder="{{ __('dental.specialty_sheets.system_brand') }}" class="w-full rounded-xl border-slate-200 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="data[diameter_mm]" placeholder="{{ __('dental.specialty_sheets.diameter_mm') }}" class="rounded-xl border-slate-200 text-xs">
                    <input type="text" name="data[length_mm]" placeholder="{{ __('dental.specialty_sheets.length_mm') }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="data[lot_number]" placeholder="{{ __('dental.specialty_sheets.lot_number') }}" class="rounded-xl border-slate-200 text-xs">
                    <input type="date" name="data[expiry_date]" title="{{ __('dental.specialty_sheets.expiry_date') }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="data[bone_quality]" class="rounded-xl border-slate-200 text-xs">
                        <option value="">{{ __('dental.specialty_sheets.bone_quality') }}</option>
                        <option value="D1">D1</option>
                        <option value="D2">D2</option>
                        <option value="D3">D3</option>
                        <option value="D4">D4</option>
                    </select>
                    <input type="text" name="data[torque_ncm]" placeholder="{{ __('dental.specialty_sheets.torque_ncm') }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="data[isq]" placeholder="{{ __('dental.specialty_sheets.isq') }}" class="rounded-xl border-slate-200 text-xs">
                    <input type="date" name="data[healing_abutment_date]" title="{{ __('dental.specialty_sheets.healing_abutment_date') }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="date" name="data[osseointegration_date]" title="{{ __('dental.specialty_sheets.osseointegration_date') }}" class="rounded-xl border-slate-200 text-xs">
                    <input type="text" name="data[graft_notes]" placeholder="{{ __('dental.specialty_sheets.graft_notes') }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <textarea name="notes" rows="2" placeholder="{{ __('dental.chart.notes') }}" class="w-full rounded-xl border-slate-200 text-xs"></textarea>
                <button type="submit" class="w-full py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">{{ __('dental.common.save') }}</button>
            </form>
        </details>

        {{-- Orthodontics --}}
        <details class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4" {{ $typeFilter === 'ortho' ? 'open' : '' }}>
            <summary class="cursor-pointer text-sm font-bold text-slate-900">+ {{ __('dental.specialty_sheets.type_ortho') }}</summary>
            <form method="POST" action="{{ route('dental.specialty-sheets.store', $patient) }}" class="mt-3 space-y-2.5 text-xs">
                @csrf
                <input type="hidden" name="sheet_type" value="ortho">
                <input type="text" name="title" placeholder="{{ __('dental.specialty_sheets.sheet_title') }}" required class="w-full rounded-xl border-slate-200 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <select name="data[angle_class]" class="rounded-xl border-slate-200 text-xs">
                        <option value="Class I">{{ __('dental.specialty_sheets.angle_class_1') }}</option>
                        <option value="Class II">{{ __('dental.specialty_sheets.angle_class_2') }}</option>
                        <option value="Class III">{{ __('dental.specialty_sheets.angle_class_3') }}</option>
                    </select>
                    <input type="date" name="performed_at" value="{{ today()->toDateString() }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="data[overjet_mm]" placeholder="{{ __('dental.specialty_sheets.overjet_mm') }}" class="rounded-xl border-slate-200 text-xs">
                    <input type="text" name="data[overbite_mm]" placeholder="{{ __('dental.specialty_sheets.overbite_mm') }}" class="rounded-xl border-slate-200 text-xs">
                </div>
                <input type="text" name="data[appliance]" placeholder="{{ __('dental.specialty_sheets.appliance') }}" class="w-full rounded-xl border-slate-200 text-xs">
                <input type="text" name="data[wire_or_stage]" placeholder="{{ __('dental.specialty_sheets.wire_or_stage') }}" class="w-full rounded-xl border-slate-200 text-xs">
                <input type="text" name="data[elastics]" placeholder="{{ __('dental.specialty_sheets.elastics') }}" class="w-full rounded-xl border-slate-200 text-xs">
                <textarea name="data[cephalometric_analysis]" rows="2" placeholder="{{ __('dental.specialty_sheets.cephalometric_analysis') }}" class="w-full rounded-xl border-slate-200 text-xs"></textarea>
                <textarea name="data[progress_comparison]" rows="2" placeholder="{{ __('dental.specialty_sheets.progress_comparison') }}" class="w-full rounded-xl border-slate-200 text-xs"></textarea>
                <textarea name="notes" rows="2" placeholder="{{ __('dental.chart.notes') }}" class="w-full rounded-xl border-slate-200 text-xs"></textarea>
                <button type="submit" class="w-full py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">{{ __('dental.common.save') }}</button>
            </form>
        </details>
    </div>

    {{-- Sheet History --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.specialty_sheets.history') }}</h2>
        </div>

        @if($sheets->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.specialty_sheets.empty') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($sheets as $sheet)
                    <div class="p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-primary-50 text-primary-700">
                                    {{ __('dental.specialty_sheets.type_' . $sheet->sheet_type) }}
                                </span>
                                <span class="text-sm font-bold text-slate-900">{{ $sheet->title }}</span>
                                @if($sheet->tooth_number)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-bold">#{{ $sheet->tooth_number }}</span>
                                @endif
                                <span class="text-xs text-slate-500">{{ $sheet->performed_at?->format('Y-m-d') }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('dental.specialty-sheets.update', $sheet) }}">
                                    @csrf
                                    @method('PUT')
                                    <select name="status" onchange="this.form.submit()" class="rounded-lg border-slate-200 text-xs py-1">
                                        @foreach(\App\Models\Dental\DentalSpecialtySheet::STATUSES as $st)
                                            <option value="{{ $st }}" @selected($sheet->status === $st)>{{ __('dental.specialty_sheets.statuses.' . $st) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                                <a href="{{ route('dental.specialty-sheets.pdf', $sheet) }}" target="_blank" rel="noopener"
                                   class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">PDF</a>
                                <form method="POST" action="{{ route('dental.specialty-sheets.destroy', $sheet) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">{{ __('dental.common.delete') }}</button>
                                </form>
                            </div>
                        </div>

                        @if(!empty($sheet->data))
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 text-xs">
                                @foreach(array_filter($sheet->data, fn ($v) => $v !== null && $v !== '') as $k => $v)
                                    @php
                                        $labelKey = 'dental.specialty_sheets.' . $k;
                                        $fieldLabel = \Illuminate\Support\Facades\Lang::has($labelKey)
                                            ? __($labelKey)
                                            : ucwords(str_replace('_', ' ', (string) $k));
                                    @endphp
                                    <div class="rounded-lg bg-slate-50 border border-slate-100 px-2.5 py-1.5">
                                        <span class="block text-[10px] text-slate-400 uppercase">{{ $fieldLabel }}</span>
                                        <span class="font-semibold text-slate-800">{{ is_array($v) ? implode(', ', $v) : $v }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($sheet->notes)
                            <p class="text-xs text-slate-600 whitespace-pre-line">{{ $sheet->notes }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
