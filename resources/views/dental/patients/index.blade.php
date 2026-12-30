@extends('layouts.dental')

@section('title', __('dental.patients.title'))
@section('header', __('dental.patients.title'))

@section('content')
<div class="space-y-5">
    {{-- Search + Quick Actions --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('dental.patients.index') }}" class="flex-1 flex gap-2">
            <input type="text" name="q" value="{{ $search }}"
                   placeholder="{{ __('dental.patients.search_placeholder') }}"
                   class="w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold shrink-0">
                {{ __('dental.patients.search_btn') }}
            </button>
        </form>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="document.getElementById('import-modal').classList.remove('hidden')"
                    class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">
                ↑ {{ __('dental.patients.import_button') }}
            </button>
            <button type="button" onclick="document.getElementById('add-patient-modal').classList.remove('hidden')"
                    class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold shadow-sm">
                + {{ __('dental.patients.add_patient') }}
            </button>
        </div>
    </div>

    {{-- Step 2 of CSV/Excel Import: Column Mapping Card --}}
    @if(!empty($importPreview))
        <form method="POST" action="{{ route('dental.patients.import.commit') }}" class="bg-indigo-50 border border-indigo-200 rounded-2xl p-5 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $importPreview['token'] }}">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-indigo-950">{{ __('dental.patients.import_title') }}</h3>
                    <p class="text-xs text-indigo-700">{{ __('dental.patients.rows_detected', ['count' => $importPreview['total_rows']]) }}</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach(['name' => __('dental.patients.col_name'), 'phone' => __('dental.patients.col_phone'), 'email' => __('dental.patients.col_email'), 'date_of_birth' => __('dental.patients.col_dob'), 'gender' => __('dental.patients.col_gender'), 'allergies' => __('dental.patients.col_allergies'), 'notes' => __('dental.patients.col_notes')] as $field => $label)
                    <div class="bg-white rounded-xl border border-indigo-100 p-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }}</label>
                        <select name="mapping[{{ $field }}]" class="w-full rounded-lg border-slate-200 text-xs">
                            <option value="">{{ __('dental.patients.import_skip') }}</option>
                            @foreach($importPreview['headers'] as $idx => $header)
                                <option value="{{ $idx }}" @selected(($importPreview['suggested_mapping'][$field] ?? null) === $idx)>
                                    {{ $header ?: __('dental.patients.column_n', ['num' => $idx + 1]) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm">
                    {{ __('dental.patients.import_commit_btn') }}
                </button>
            </div>
        </form>
    @endif

    {{-- Patients Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if($patients->isEmpty())
            <div class="px-5 py-14 text-center text-sm text-slate-400">
                {{ __('dental.patients.no_patients') }}
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($patients as $patient)
                    @php
                        $allergies = $patient->patientData?->allergies ?? [];
                        $allergies = is_array($allergies) ? array_values(array_filter($allergies)) : [];
                    @endphp
                    <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('dental.patients.show', $patient) }}" class="text-sm font-bold text-slate-900 hover:text-primary-700">
                                    {{ $patient->name }}
                                </a>
                                @foreach($allergies as $al)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-semibold">
                                        ⚠ {{ $al }}
                                    </span>
                                @endforeach
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ $patient->phone ?: '—' }}
                                @if($patient->date_of_birth) • {{ $patient->date_of_birth->format('Y-m-d') }} @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('dental.patients.show', $patient) }}"
                               class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                {{ __('dental.patients.open_profile') }}
                            </a>
                            @if(\App\Support\DentalPermissions::can(auth()->user(), 'clinical'))
                                <a href="{{ route('dental.chart.show', $patient) }}"
                                   class="px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                                    {{ __('dental.patients.open_chart') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $patients->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Add Patient Modal --}}
<div id="add-patient-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <form method="POST" action="{{ route('dental.patients.store') }}" class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl">
        @csrf
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">{{ __('dental.patients.add_patient') }}</h3>
            <button type="button" onclick="document.getElementById('add-patient-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.patients.full_name') }}</label>
                <input type="text" name="name" required class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.patients.phone') }}</label>
                <input type="text" name="phone" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.patients.email') }}</label>
                <input type="email" name="email" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.patients.dob') }}</label>
                <input type="date" name="date_of_birth" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.patients.gender') }}</label>
                <select name="gender" class="w-full rounded-xl border-slate-200 text-sm">
                    <option value="">—</option>
                    <option value="male">{{ __('dental.patients.male') }}</option>
                    <option value="female">{{ __('dental.patients.female') }}</option>
                    <option value="other">{{ __('dental.patients.other') }}</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.patients.allergies') }}</label>
                <input type="text" name="allergies" placeholder="{{ __('dental.patients.allergies_placeholder') }}" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.patients.notes') }}</label>
                <textarea name="notes" rows="2" class="w-full rounded-xl border-slate-200 text-sm"></textarea>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('add-patient-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                {{ __('dental.common.cancel') }}
            </button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                {{ __('dental.patients.save') }}
            </button>
        </div>
    </form>
</div>

{{-- Import CSV/XLSX Modal --}}
<div id="import-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <form method="POST" action="{{ route('dental.patients.import.preview') }}" enctype="multipart/form-data" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
        @csrf
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">{{ __('dental.patients.import_title') }}</h3>
            <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
        </div>
        <p class="text-xs text-slate-500">{{ __('dental.patients.import_hint') }}</p>
        <input type="file" name="import_file" accept=".csv,.xlsx,.txt" required
               class="w-full rounded-xl border border-slate-200 p-2 text-sm file:me-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary-700">
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                {{ __('dental.common.cancel') }}
            </button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                {{ __('dental.patients.import_preview_btn') }}
            </button>
        </div>
    </form>
</div>
@endsection
