@extends('layouts.dental')

@section('title', __('dental.perio.title') . ' — ' . $patient->name)
@section('header', __('dental.perio.title') . ' — ' . $patient->name)

@section('content')
@php
    $prefill = $activeExam?->measurements ?? [];
    $bopDelta = ($activeExam && $compareExam) ? round((float) $activeExam->bop_percentage - (float) $compareExam->bop_percentage, 1) : null;
    $depthDelta = ($activeExam && $compareExam) ? ((int) $activeExam->sites_ge_4mm - (int) $compareExam->sites_ge_4mm) : null;
@endphp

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

        @if($activeExam)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dental.perio.pdf', $activeExam) }}" target="_blank" rel="noopener"
                   class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                    {{ __('dental.perio.download_pdf') }}
                </a>
                <form method="POST" action="{{ route('dental.perio.destroy', $activeExam) }}" onsubmit="return confirm('{{ __('dental.perio.delete_confirm') }}')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                        {{ __('dental.common.delete') }}
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- KPI Strip for Active Exam --}}
    @if($activeExam)
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-[11px] text-slate-500">{{ __('dental.perio.bop') }}</p>
                <p class="text-xl font-bold text-rose-600 mt-1 tabular-nums">{{ number_format((float) $activeExam->bop_percentage, 1) }}%</p>
                @if($bopDelta !== null)
                    <p class="text-[10px] font-semibold {{ $bopDelta <= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $bopDelta > 0 ? '+' : '' }}{{ $bopDelta }}% vs {{ $compareExam->recorded_at?->format('Y-m-d') }}
                    </p>
                @endif
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-[11px] text-slate-500">{{ __('dental.perio.plaque') }}</p>
                <p class="text-xl font-bold text-amber-600 mt-1 tabular-nums">{{ number_format((float) $activeExam->plaque_percentage, 1) }}%</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-[11px] text-slate-500">{{ __('dental.perio.max_depth') }}</p>
                <p class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ $activeExam->max_depth_mm }} mm</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-[11px] text-slate-500">{{ __('dental.perio.sites_ge_4') }}</p>
                <p class="text-xl font-bold text-amber-700 mt-1 tabular-nums">{{ $activeExam->sites_ge_4mm }}</p>
                @if($depthDelta !== null)
                    <p class="text-[10px] font-semibold {{ $depthDelta <= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $depthDelta > 0 ? '+' : '' }}{{ $depthDelta }}
                    </p>
                @endif
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <p class="text-[11px] text-slate-500">{{ __('dental.perio.sites_ge_6') }}</p>
                <p class="text-xl font-bold text-rose-700 mt-1 tabular-nums">{{ $activeExam->sites_ge_6mm }}</p>
            </div>
        </div>
    @endif

    {{-- Exam History Switcher --}}
    @if($exams->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-slate-600 me-1">{{ __('dental.perio.history') }}:</span>
            @foreach($exams as $ex)
                <a href="{{ route('dental.perio.index', ['patient' => $patient->id, 'exam_id' => $ex->id]) }}"
                   class="px-3 py-1 rounded-lg text-xs font-semibold border transition {{ $activeExam?->id === $ex->id ? 'bg-primary-600 text-white border-primary-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-primary-300' }}">
                    {{ $ex->recorded_at?->format('Y-m-d H:i') }} ({{ number_format((float) $ex->bop_percentage, 0) }}% BOP)
                </a>
            @endforeach
        </div>
    @endif

    {{-- New 6-Point Periodontal Exam Form --}}
    <form method="POST" action="{{ route('dental.perio.store', $patient) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-5">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">{{ __('dental.perio.new_exam') }}</h2>
                <p class="text-xs text-slate-500">{{ __('dental.perio.legend') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="date" name="recorded_at" value="{{ today()->toDateString() }}" class="rounded-xl border-slate-200 text-xs">
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm">
                    {{ __('dental.perio.save_exam') }}
                </button>
            </div>
        </div>

        @foreach([
            ['label' => __('dental.chart.upper_jaw'), 'teeth' => $upperTeeth],
            ['label' => __('dental.chart.lower_jaw'), 'teeth' => $lowerTeeth],
        ] as $arch)
            <div class="space-y-2">
                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $arch['label'] }}</h3>
                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-[11px] min-w-[920px]">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-2 py-2 text-start font-bold">{{ __('dental.chart.tooth') }}</th>
                                <th class="px-2 py-2 text-center font-semibold">{{ __('dental.perio.pd_buccal') }}</th>
                                <th class="px-2 py-2 text-center font-semibold">{{ __('dental.perio.pd_lingual') }}</th>
                                <th class="px-2 py-2 text-center font-semibold">{{ __('dental.perio.recession') }}</th>
                                <th class="px-2 py-2 text-center font-semibold">BOP (6)</th>
                                <th class="px-2 py-2 text-center font-semibold">{{ __('dental.perio.mobility') }}</th>
                                <th class="px-2 py-2 text-center font-semibold">{{ __('dental.perio.furcation') }}</th>
                                <th class="px-2 py-2 text-center font-semibold">{{ __('dental.perio.plaque_short') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($arch['teeth'] as $tooth)
                                @php
                                    $row = $prefill[(string) $tooth] ?? [];
                                    $pdB = $row['pd_b'] ?? [0, 0, 0];
                                    $pdL = $row['pd_l'] ?? [0, 0, 0];
                                    $recB = $row['rec_b'] ?? [0, 0, 0];
                                    $bop = $row['bop'] ?? [false, false, false, false, false, false];
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-2 py-1.5 font-bold text-primary-700">#{{ $tooth }}</td>
                                    <td class="px-2 py-1.5">
                                        <div class="flex items-center justify-center gap-1">
                                            @for($i = 0; $i < 3; $i++)
                                                <input type="number" min="0" max="15" name="measurements[{{ $tooth }}][pd_b][{{ $i }}]" value="{{ (int) ($pdB[$i] ?? 0) }}"
                                                       class="perio-pd w-11 rounded-md border-slate-200 px-1 py-0.5 text-center text-[11px] tabular-nums">
                                            @endfor
                                        </div>
                                    </td>
                                    <td class="px-2 py-1.5">
                                        <div class="flex items-center justify-center gap-1">
                                            @for($i = 0; $i < 3; $i++)
                                                <input type="number" min="0" max="15" name="measurements[{{ $tooth }}][pd_l][{{ $i }}]" value="{{ (int) ($pdL[$i] ?? 0) }}"
                                                       class="perio-pd w-11 rounded-md border-slate-200 px-1 py-0.5 text-center text-[11px] tabular-nums">
                                            @endfor
                                        </div>
                                    </td>
                                    <td class="px-2 py-1.5">
                                        <div class="flex items-center justify-center gap-1">
                                            @for($i = 0; $i < 3; $i++)
                                                <input type="number" min="0" max="15" name="measurements[{{ $tooth }}][rec_b][{{ $i }}]" value="{{ (int) ($recB[$i] ?? 0) }}"
                                                       class="w-11 rounded-md border-slate-200 px-1 py-0.5 text-center text-[11px] tabular-nums">
                                            @endfor
                                        </div>
                                    </td>
                                    <td class="px-2 py-1.5">
                                        <div class="flex items-center justify-center gap-1">
                                            @for($i = 0; $i < 6; $i++)
                                                <input type="checkbox" name="measurements[{{ $tooth }}][bop][{{ $i }}]" value="1" {{ ! empty($bop[$i]) ? 'checked' : '' }}
                                                       class="rounded border-rose-300 text-rose-600">
                                            @endfor
                                        </div>
                                    </td>
                                    <td class="px-2 py-1.5 text-center">
                                        <select name="measurements[{{ $tooth }}][mobility]" class="rounded-md border-slate-200 py-0.5 text-[11px]">
                                            @for($m = 0; $m <= 3; $m++)
                                                <option value="{{ $m }}" @selected((int) ($row['mobility'] ?? 0) === $m)>{{ $m }}</option>
                                            @endfor
                                        </select>
                                    </td>
                                    <td class="px-2 py-1.5 text-center">
                                        <select name="measurements[{{ $tooth }}][furcation]" class="rounded-md border-slate-200 py-0.5 text-[11px]">
                                            @for($f = 0; $f <= 3; $f++)
                                                <option value="{{ $f }}" @selected((int) ($row['furcation'] ?? 0) === $f)>{{ $f }}</option>
                                            @endfor
                                        </select>
                                    </td>
                                    <td class="px-2 py-1.5 text-center">
                                        <input type="checkbox" name="measurements[{{ $tooth }}][plaque]" value="1" {{ ! empty($row['plaque']) ? 'checked' : '' }}
                                               class="rounded border-amber-300 text-amber-600">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.chart.notes') }}</label>
            <textarea name="notes" rows="2" class="w-full rounded-xl border-slate-200 text-sm">{{ $activeExam?->notes }}</textarea>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const tint = (el) => {
            const v = parseInt(el.value || '0', 10);
            el.classList.remove('bg-rose-100', 'text-rose-800', 'border-rose-400', 'bg-amber-100', 'text-amber-800', 'border-amber-400', 'bg-emerald-50', 'text-emerald-800');
            if (v >= 6) el.classList.add('bg-rose-100', 'text-rose-800', 'border-rose-400');
            else if (v >= 4) el.classList.add('bg-amber-100', 'text-amber-800', 'border-amber-400');
            else if (v >= 1) el.classList.add('bg-emerald-50', 'text-emerald-800');
        };
        document.querySelectorAll('.perio-pd').forEach((el) => {
            tint(el);
            el.addEventListener('input', () => tint(el));
        });
    })();
</script>
@endpush
