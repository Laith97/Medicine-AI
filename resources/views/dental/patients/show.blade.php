@extends('layouts.dental')

@section('title', $patient->name)
@section('header', __('dental.patients.profile_title') . ' — ' . $patient->name)

@section('content')
@php
    $canClinical = \App\Support\DentalPermissions::can(auth()->user(), 'clinical');
    $allergies = is_array($patientData?->allergies) ? array_values(array_filter($patientData->allergies)) : [];
    $waReview = \App\Support\WhatsAppLink::postVisitReview($patient, $dentalClinic, $dentalLocale ?? 'en');
    $remaining = $installments->isNotEmpty()
        ? $installmentOutstanding
        : max(0, round($totalPlanned - $totalPaid, 2));
@endphp

<div class="space-y-6">
    {{-- Header Summary --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xl font-bold text-slate-900">{{ $patient->name }}</h2>
                @foreach($allergies as $al)
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 text-xs font-bold">
                        ⚠ {{ __('dental.today.allergy_prefix') }}: {{ $al }}
                    </span>
                @endforeach
            </div>
            <p class="text-xs text-slate-500">
                {{ $patient->phone ?: '—' }}
                @if($patient->date_of_birth) • {{ $patient->date_of_birth->format('Y-m-d') }} @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($canClinical)
                <a href="{{ route('dental.chart.show', $patient) }}"
                   class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold shadow-sm">
                    {{ __('dental.patients.open_chart') }}
                </a>
            @endif
            @if($waReview)
                <a href="{{ $waReview }}" target="_blank" rel="noopener"
                   class="px-4 py-2 rounded-xl bg-green-600 hover:bg-green-700 text-white text-sm font-semibold">
                    {{ __('dental.today.whatsapp_review') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Balance Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">{{ __('dental.patients.total_planned') }}</p>
            <p class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ number_format($totalPlanned, 2) }} {{ $dentalClinic->currency ?: 'USD' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">{{ __('dental.patients.total_paid') }}</p>
            <p class="text-xl font-bold text-emerald-700 mt-1 tabular-nums">{{ number_format($totalPaid, 2) }} {{ $dentalClinic->currency ?: 'USD' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">{{ __('dental.patients.remaining') }}</p>
            <p class="text-xl font-bold text-amber-600 mt-1 tabular-nums">{{ number_format($remaining, 2) }} {{ $dentalClinic->currency ?: 'USD' }}</p>
        </div>
    </div>

    @if(! $canClinical)
        <p class="text-xs text-slate-500">{{ __('dental.patients.clinical_restricted') }}</p>
    @else
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Medical History & Allergies Form --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-4">{{ __('dental.patients.medical_section') }}</h3>
            <form method="POST" action="{{ route('dental.patients.update', $patient) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.patients.full_name') }}</label>
                    <input type="text" name="name" value="{{ $patient->name }}" required class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.patients.phone') }}</label>
                        <input type="text" name="phone" value="{{ $patient->phone }}" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.patients.dob') }}</label>
                        <input type="date" name="date_of_birth" value="{{ $patient->date_of_birth?->format('Y-m-d') }}" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-rose-700 mb-1">{{ __('dental.patients.allergies') }}</label>
                    <input type="text" name="allergies" value="{{ implode(', ', $allergies) }}" placeholder="{{ __('dental.patients.allergies_placeholder') }}" class="w-full rounded-xl border-rose-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.patients.medical_history') }}</label>
                    <textarea name="past_medical_history" rows="2" class="w-full rounded-xl border-slate-200 text-sm">{{ $patientData?->past_medical_history }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.patients.medications') }}</label>
                    <textarea name="medication_history" rows="2" class="w-full rounded-xl border-slate-200 text-sm">{{ $patientData?->medication_history }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.patients.notes') }}</label>
                    <textarea name="additional_notes" rows="2" class="w-full rounded-xl border-slate-200 text-sm">{{ $patientData?->additional_notes }}</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">
                    {{ __('dental.patients.save_medical') }}
                </button>
            </form>
        </div>

        {{-- Before/After Sliders & X-Ray Gallery --}}
        <div class="lg:col-span-7 space-y-6">
            {{-- Before/After Comparison Slider --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-900">{{ __('dental.patients.before_after_section') }}</h3>

                @foreach($beforeAfterPairs as $idx => $pair)
                    @php
                        $sliderPayloadId = 'ba-slider-' . $idx;
                        $sliderProps = [
                            'beforeUrl' => $pair['before']->url,
                            'afterUrl' => $pair['after']->url,
                            'beforeLabel' => __('dental.patients.before_photo'),
                            'afterLabel' => __('dental.patients.after_photo'),
                            'title' => $pair['title'],
                            'ariaLabel' => __('dental.patients.before_after_section'),
                        ];
                    @endphp
                    <div class="space-y-2">
                        <script type="application/json" id="{{ $sliderPayloadId }}">@json($sliderProps)</script>
                        <div data-dental-component="before-after-slider" data-props-id="{{ $sliderPayloadId }}"></div>
                    </div>
                @endforeach

                <form method="POST" action="{{ route('dental.patients.media.store', $patient) }}" enctype="multipart/form-data"
                      class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                    @csrf
                    <input type="hidden" name="upload_mode" value="pair">
                    <div class="sm:col-span-2">
                        <input type="text" name="title" placeholder="{{ __('dental.patients.case_title_placeholder') }}" class="w-full rounded-xl border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('dental.patients.before_photo') }}</label>
                        <input type="file" name="before_file" accept="image/*" required class="w-full text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('dental.patients.after_photo') }}</label>
                        <input type="file" name="after_file" accept="image/*" required class="w-full text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                            {{ __('dental.patients.upload_pair') }}
                        </button>
                    </div>
                </form>
            </div>

            {{-- X-Rays & Intraoral Photos --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-900">{{ __('dental.patients.xrays_section') }}</h3>
                @if($xrays->isEmpty())
                    <p class="text-xs text-slate-400">{{ __('dental.patients.no_media') }}</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($xrays as $item)
                            <div class="group relative rounded-xl overflow-hidden border border-slate-200 bg-slate-900 aspect-square">
                                <a href="{{ $item->url }}" target="_blank" rel="noopener">
                                    <img src="{{ $item->url }}" alt="{{ $item->title ?: $item->media_type }}" class="w-full h-full object-cover">
                                </a>
                                <form method="POST" action="{{ route('dental.patients.media.destroy', [$patient, $item]) }}" class="absolute top-2 end-2">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-6 h-6 rounded-full bg-rose-600 text-white text-xs font-bold shadow">×</button>
                                </form>
                                @if($item->title)
                                    <span class="absolute bottom-0 inset-x-0 bg-slate-900/70 text-white text-[10px] px-2 py-1 truncate">{{ $item->title }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('dental.patients.media.store', $patient) }}" enctype="multipart/form-data"
                      class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                    @csrf
                    <input type="hidden" name="upload_mode" value="single">
                    <select name="media_type" class="rounded-xl border-slate-200 text-xs">
                        <option value="xray">{{ __('dental.patients.xray') }}</option>
                        <option value="intraoral">{{ __('dental.patients.intraoral') }}</option>
                    </select>
                    <input type="text" name="title" placeholder="{{ __('dental.patients.media_title_placeholder') }}" class="rounded-xl border-slate-200 text-xs flex-1 min-w-[120px]">
                    <input type="file" name="file" accept="image/*" required class="text-xs">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                        {{ __('dental.patients.upload_media') }}
                    </button>
                </form>
            </div>

            {{-- 3D Intraoral Scans (STL / PLY / OBJ) --}}
            @php
                $scansPayload = $scans3d->map(function ($m) {
                    $ext = strtolower(pathinfo($m->file_path, PATHINFO_EXTENSION));
                    return [
                        'id' => $m->id,
                        'title' => $m->title ?: ('3D Scan #' . $m->id),
                        'format' => in_array($ext, ['stl', 'ply', 'obj'], true) ? $ext : 'stl',
                        'url' => $m->url,
                        'taken_at' => $m->taken_at?->toDateString(),
                        'notes' => $m->notes,
                    ];
                })->values()->all();
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-900">{{ __('dental.patients.scans_3d_section') }}</h3>
                    <span class="text-[11px] font-medium text-slate-500">{{ __('dental.patients.scan_3d_hint') }}</span>
                </div>

                <script type="application/json" id="dental-scan-viewer-props">@json(['scans' => $scansPayload, 'isAr' => ($dentalLocale ?? app()->getLocale()) === 'ar'])</script>
                <div data-dental-component="scan-viewer-3d" data-props-id="dental-scan-viewer-props"></div>

                @if($scans3d->isNotEmpty())
                    <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                        @foreach($scans3d as $scan)
                            <div class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-900">{{ $scan->title ?: ('3D Scan #' . $scan->id) }}</span>
                                    <span class="ms-1.5 px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-semibold uppercase text-[10px]">
                                        {{ strtolower(pathinfo($scan->file_path, PATHINFO_EXTENSION)) }}
                                    </span>
                                    @if($scan->taken_at)
                                        <span class="ms-2 text-slate-400">{{ $scan->taken_at->format('Y-m-d') }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ $scan->url }}" class="text-primary-700 font-semibold hover:underline">
                                        {{ __('dental.patients.download_scan') }}
                                    </a>
                                    <form method="POST" action="{{ route('dental.patients.media.destroy', [$patient, $scan]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 hover:bg-rose-100 font-bold">
                                            ×
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400">{{ __('dental.patients.no_scans_3d') }}</p>
                @endif

                <form method="POST" action="{{ route('dental.patients.media.store', $patient) }}" enctype="multipart/form-data"
                      class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                    @csrf
                    <input type="hidden" name="upload_mode" value="scan_3d">
                    <input type="text" name="title" placeholder="{{ __('dental.patients.scan_title_placeholder') }}" class="rounded-xl border-slate-200 text-xs flex-1 min-w-[140px]">
                    <input type="file" name="file" accept=".stl,.ply,.obj" required class="text-xs">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
                        {{ __('dental.patients.upload_scan_3d') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- Treatment History --}}
    @if($canClinical)
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">{{ __('dental.patients.treatment_history') }}</h3>
            <a href="{{ route('dental.chart.show', $patient) }}" class="text-xs font-semibold text-primary-700 hover:underline">
                {{ __('dental.patients.open_chart') }} →
            </a>
        </div>
        @if($treatments->isEmpty())
            <div class="px-5 py-10 text-center text-xs text-slate-400">{{ __('dental.patients.no_treatments') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($treatments as $rec)
                    <div class="px-5 py-3 flex items-center justify-between text-sm">
                        <div>
                            <span class="font-bold text-primary-700 me-2">#{{ $rec->tooth_number }}</span>
                            <span class="font-medium text-slate-900">{{ $rec->procedure?->localizedName() ?? $rec->procedure_name_snapshot }}</span>
                            @if($rec->shade)<span class="ms-2 text-xs px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">{{ $rec->shade }}</span>@endif
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                {{ __('dental.tooth_statuses.' . $rec->status) }}
                            </span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ number_format((float) $rec->price, 2) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
    @endif
</div>
@endsection
