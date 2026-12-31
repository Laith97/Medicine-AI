@extends('layouts.dental')

@section('title', __('dental.prescriptions.title'))
@section('header', __('dental.prescriptions.title'))

@section('content')
@php
    $canPrescribe = \App\Support\DentalPermissions::canPrescribe(auth()->user());
    $allTemplatesForJs = collect($rxTemplates ?? [])->map(fn ($t) => [
        'id' => 'builtin:'.$t['key'],
        'name' => $t['name'],
        'items' => $t['items'],
    ])->concat(collect($customTemplates ?? [])->map(fn ($t) => [
        'id' => 'custom:'.$t->id,
        'name' => $t->name,
        'items' => $t->items ?? [],
    ]))->values()->all();
@endphp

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

        @if(! $canPrescribe)
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs font-semibold text-slate-600">
                {{ __('dental.prescriptions.prescribe_restricted') }}
            </div>
        @else
            {{-- Prescription Templates --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-bold text-slate-900 uppercase">{{ __('dental.prescriptions.templates') }}</h3>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <select id="rx-template-select" class="rounded-xl border-slate-200 text-xs py-1.5">
                            <option value="">—</option>
                            @foreach($rxTemplates ?? [] as $tpl)
                                <option value="builtin:{{ $tpl['key'] }}">{{ $tpl['name'] }} ({{ count($tpl['items']) }})</option>
                            @endforeach
                            @foreach($customTemplates ?? [] as $ct)
                                <option value="custom:{{ $ct->id }}">{{ $ct->name }} ({{ count($ct->items ?? []) }})</option>
                            @endforeach
                        </select>
                        <button type="button" id="rx-apply-template-btn" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                            {{ __('dental.prescriptions.apply_template') }}
                        </button>
                        <button type="button" id="rx-clear-template-btn" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                            {{ __('dental.common.cancel') }}
                        </button>
                    </div>
                </div>
                <div id="rx-template-preview" class="hidden text-xs text-slate-600 space-y-1"></div>
                @if(! empty($customTemplates) && $customTemplates->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-slate-200">
                        <span class="text-[11px] font-semibold text-slate-500">{{ __('dental.prescriptions.custom_template') }}:</span>
                        @foreach($customTemplates as $ct)
                            <form method="POST" action="{{ route('dental.prescriptions.templates.destroy', $ct) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold">
                                    {{ $ct->name }} ×
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </div>

            <form id="rx-form" method="POST" action="{{ route('dental.prescriptions.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                @csrf
                <div id="rx-template-items-host"></div>
                <div class="sm:col-span-3">
                    <select name="patient_id" required class="w-full rounded-xl border-slate-200 text-sm">
                        <option value="">{{ __('dental.notes.patient') }}</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" {{ (int) old('patient_id') === (int) $patient->id ? 'selected' : '' }}>{{ $patient->name }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="text" name="medication_name" value="{{ old('medication_name') }}" required data-rx-required="1" placeholder="{{ __('dental.prescriptions.medication') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
                <input type="text" name="dosage" value="{{ old('dosage') }}" required data-rx-required="1" placeholder="{{ __('dental.prescriptions.dosage') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
                <input type="text" name="frequency" value="{{ old('frequency') }}" required data-rx-required="1" placeholder="{{ __('dental.prescriptions.frequency') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
                <input type="text" name="duration" value="{{ old('duration') }}" required data-rx-required="1" placeholder="{{ __('dental.prescriptions.duration') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
                <input type="text" name="route" value="{{ old('route') }}" placeholder="{{ __('dental.prescriptions.route') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
                <input type="text" name="form" value="{{ old('form') }}" placeholder="{{ __('dental.prescriptions.form') }}" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
                <input type="number" name="quantity" value="{{ old('quantity') }}" min="1" placeholder="{{ __('dental.prescriptions.quantity') }}" class="sm:col-span-1 rounded-xl border-slate-200 text-sm">
                <input type="number" name="refills" value="{{ old('refills', 0) }}" min="0" max="20" placeholder="{{ __('dental.prescriptions.refills') }}" class="sm:col-span-1 rounded-xl border-slate-200 text-sm">
                <input type="text" name="indication" value="{{ old('indication') }}" placeholder="{{ __('dental.prescriptions.indication') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
                <input type="text" name="instructions" value="{{ old('instructions') }}" placeholder="{{ __('dental.prescriptions.instructions') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
                <button type="submit" class="sm:col-span-2 px-3 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                    {{ __('dental.notes.add') }}
                </button>
                <input type="text" name="save_as_template_name" placeholder="{{ __('dental.prescriptions.template_name') }}" class="sm:col-span-4 rounded-xl border-slate-200 text-sm">
                <input type="text" name="save_as_template_category" placeholder="{{ __('dental.prescriptions.template_category') }}" class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
                <label class="sm:col-span-12 flex items-center gap-2 text-xs font-semibold text-rose-700">
                    <input type="checkbox" name="force_prescription" value="1" class="rounded border-rose-300 text-rose-600">
                    {{ __('dental.prescriptions.interaction_override') }}
                </label>
            </form>
        @endif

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
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="{{ route('dental.prescriptions.print', $prescription) }}" target="_blank" rel="noopener"
                               class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                {{ __('dental.prescriptions.print_rx') }}
                            </a>
                            <a href="{{ route('dental.prescriptions.print', [$prescription, 'bundle' => 1]) }}" target="_blank" rel="noopener"
                               class="px-2.5 py-1.5 rounded-lg bg-primary-50 hover:bg-primary-100 text-primary-700 text-xs font-semibold">
                                {{ __('dental.prescriptions.print_day_rx') }}
                            </a>
                            @if($canPrescribe)
                                <form method="POST" action="{{ route('dental.prescriptions.destroy', $prescription) }}" onsubmit="return confirm('{{ __('dental.prescriptions.delete_confirm') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                        {{ __('dental.common.delete') }}
                                    </button>
                                </form>
                            @endif
                        </div>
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

@if($canPrescribe)
@push('scripts')
<script>
(function () {
    const templates = @json($allTemplatesForJs);
    const select = document.getElementById('rx-template-select');
    const applyBtn = document.getElementById('rx-apply-template-btn');
    const clearBtn = document.getElementById('rx-clear-template-btn');
    const host = document.getElementById('rx-template-items-host');
    const preview = document.getElementById('rx-template-preview');
    const form = document.getElementById('rx-form');
    if (!select || !applyBtn || !form || !host) return;

    const fieldNames = ['medication_name', 'dosage', 'frequency', 'duration', 'quantity', 'refills', 'route', 'form', 'indication', 'instructions'];

    const clearTemplate = () => {
        host.innerHTML = '';
        if (preview) {
            preview.innerHTML = '';
            preview.classList.add('hidden');
        }
        form.querySelectorAll('[data-rx-required="1"]').forEach((input) => {
            input.setAttribute('required', 'required');
        });
    };

    const applyTemplate = () => {
        clearTemplate();
        const match = templates.find((t) => t.id === select.value);
        if (!match || !Array.isArray(match.items) || match.items.length === 0) return;

        form.querySelectorAll('[data-rx-required="1"]').forEach((input) => {
            input.removeAttribute('required');
        });

        const first = match.items[0];
        fieldNames.forEach((field) => {
            const input = form.querySelector(`[name="${field}"]`);
            if (input && first[field] !== undefined && first[field] !== null) {
                input.value = first[field];
            }
        });

        match.items.forEach((item, idx) => {
            fieldNames.forEach((field) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = `items[${idx}][${field}]`;
                hidden.value = item[field] ?? '';
                host.appendChild(hidden);
            });
        });

        if (preview) {
            preview.innerHTML = '';
            const title = document.createElement('p');
            title.className = 'font-bold text-slate-800';
            title.textContent = match.name;
            preview.appendChild(title);
            match.items.forEach((item) => {
                const row = document.createElement('p');
                row.textContent = `• ${item.medication_name} — ${item.dosage} ${item.frequency} ${item.duration}`;
                preview.appendChild(row);
            });
            preview.classList.remove('hidden');
        }
    };

    applyBtn.addEventListener('click', applyTemplate);
    clearBtn?.addEventListener('click', () => {
        select.value = '';
        clearTemplate();
    });
})();
</script>
@endpush
@endif
