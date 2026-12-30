@extends('layouts.dental')

@section('title', __('dental.prescriptions.title'))
@section('header', __('dental.prescriptions.title'))

@section('content')
<div class="space-y-6">
    {{-- Prescriptions --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.prescriptions.prescriptions_title') }}</h2>
            <span class="text-xs text-slate-500">{{ $prescriptions->total() }}</span>
        </div>

        @if(session('drug_interaction_result'))
            @php $interaction = session('drug_interaction_result'); @endphp
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 space-y-1">
                @foreach(array_merge($interaction['errors'] ?? [], $interaction['warnings'] ?? []) as $message)
                    <p>• {{ $message }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('dental.prescriptions.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2">
            @csrf
            <div class="sm:col-span-3">
                <select name="patient_id" required class="w-full rounded-xl border-slate-200 text-sm">
                    <option value="">{{ __('dental.notes.patient') }}</option>
                    @foreach($patients as $patient)
                        <option value="{{ $patient->id }}" {{ (int) old('patient_id') === (int) $patient->id ? 'selected' : '' }}>{{ $patient->name }}</option>
                    @endforeach
                </select>
            </div>
            <input type="text" name="medication_name" value="{{ old('medication_name') }}" required placeholder="{{ __('dental.prescriptions.medication') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
            <input type="text" name="dosage" value="{{ old('dosage') }}" required placeholder="{{ __('dental.prescriptions.dosage') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
            <input type="text" name="frequency" value="{{ old('frequency') }}" required placeholder="{{ __('dental.prescriptions.frequency') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
            <input type="text" name="duration" value="{{ old('duration') }}" required placeholder="{{ __('dental.prescriptions.duration') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
            <input type="text" name="route" value="{{ old('route') }}" placeholder="{{ __('dental.prescriptions.route') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
            <input type="text" name="form" value="{{ old('form') }}" placeholder="{{ __('dental.prescriptions.form') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
            <input type="number" name="quantity" value="{{ old('quantity') }}" min="1" placeholder="{{ __('dental.prescriptions.quantity') }}" class="sm:col-span-1 rounded-xl border-slate-200 text-sm">
            <input type="number" name="refills" value="{{ old('refills', 0) }}" min="0" max="20" placeholder="{{ __('dental.prescriptions.refills') }}" class="sm:col-span-1 rounded-xl border-slate-200 text-sm">
            <input type="text" name="indication" value="{{ old('indication') }}" placeholder="{{ __('dental.prescriptions.indication') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
            <input type="text" name="instructions" value="{{ old('instructions') }}" placeholder="{{ __('dental.prescriptions.instructions') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
            <button type="submit" class="sm:col-span-2 px-3 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                {{ __('dental.notes.add') }}
            </button>
            <label class="sm:col-span-12 flex items-center gap-2 text-xs font-semibold text-rose-700">
                <input type="checkbox" name="force_prescription" value="1" class="rounded border-rose-300 text-rose-600">
                {{ __('dental.prescriptions.interaction_override') }}
            </label>
        </form>

        @if($prescriptions->isEmpty())
            <div class="py-8 text-center text-sm text-slate-400">{{ __('dental.prescriptions.empty') }}</div>
        @else
            <div class="divide-y divide-slate-100 border-t border-slate-100">
                @foreach($prescriptions as $prescription)
                    <div class="py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold text-slate-900">{{ $prescription->medication_name }}</p>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-primary-50 text-primary-700">
                                    {{ $prescription->patient->name ?? '—' }}
                                </span>
                                <span class="text-xs text-slate-500">{{ $prescription->dosage }} · {{ $prescription->frequency }} · {{ $prescription->duration }}</span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                @if($prescription->route || $prescription->form)
                                    {{ collect([$prescription->route, $prescription->form])->filter()->implode(' / ') }}
                                    ·
                                @endif
                                {{ __('dental.common.dr_prefix') }} {{ $prescription->doctor->name ?? '—' }} · {{ $prescription->created_at?->format('Y-m-d H:i') }}
                                @if($prescription->instructions)
                                    · {{ $prescription->instructions }}
                                @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('dental.prescriptions.destroy', $prescription) }}" onsubmit="return confirm('{{ __('dental.prescriptions.delete_confirm') }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                {{ __('dental.common.delete') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
            @if($prescriptions->hasPages())
                <div class="pt-3 border-t border-slate-100">{{ $prescriptions->links() }}</div>
            @endif
        @endif
    </div>

    {{-- Diagnoses --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.prescriptions.diagnoses_title') }}</h2>
            <span class="text-xs text-slate-500">{{ $diagnoses->total() }}</span>
        </div>

        <form method="POST" action="{{ route('dental.diagnoses.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2">
            @csrf
            <select name="patient_id" required class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
                <option value="">{{ __('dental.notes.patient') }}</option>
                @foreach($patients as $patient)
                    <option value="{{ $patient->id }}" {{ (int) old('patient_id') === (int) $patient->id ? 'selected' : '' }}>{{ $patient->name }}</option>
                @endforeach
            </select>
            <input type="text" name="diagnosis_text" value="{{ old('diagnosis_text') }}" required placeholder="{{ __('dental.prescriptions.diagnosis_text') }}" class="sm:col-span-6 rounded-xl border-slate-200 text-sm">
            <select name="severity" required class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
                @foreach(['low', 'medium', 'high', 'critical'] as $severity)
                    <option value="{{ $severity }}" {{ old('severity', 'low') === $severity ? 'selected' : '' }}>
                        {{ __('dental.prescriptions.severity.' . $severity) }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="sm:col-span-1 px-3 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                +
            </button>
        </form>

        @if($diagnoses->isEmpty())
            <div class="py-8 text-center text-sm text-slate-400">{{ __('dental.prescriptions.diagnoses_empty') }}</div>
        @else
            <div class="divide-y divide-slate-100 border-t border-slate-100">
                @foreach($diagnoses as $diagnosis)
                    @php
                        $severityClasses = match($diagnosis->severity) {
                            'critical' => 'bg-rose-100 text-rose-800',
                            'high' => 'bg-orange-100 text-orange-800',
                            'medium' => 'bg-amber-100 text-amber-800',
                            default => 'bg-emerald-100 text-emerald-800',
                        };
                    @endphp
                    <div class="py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">{{ $diagnosis->diagnosis_text }}</p>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $severityClasses }}">
                                    {{ __('dental.prescriptions.severity.' . ($diagnosis->severity ?? 'low')) }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                                    {{ $diagnosis->patient->name ?? '—' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ __('dental.common.dr_prefix') }} {{ $diagnosis->doctor->name ?? '—' }} · {{ $diagnosis->created_at?->format('Y-m-d H:i') }}
                            </p>
                        </div>
                        <form method="POST" action="{{ route('dental.diagnoses.destroy', $diagnosis) }}" onsubmit="return confirm('{{ __('dental.prescriptions.delete_confirm') }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                {{ __('dental.common.delete') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
            @if($diagnoses->hasPages())
                <div class="pt-3 border-t border-slate-100">{{ $diagnoses->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
