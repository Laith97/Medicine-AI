@extends('layouts.dental')

@section('title', $patient->name)
@section('header', __('dental.patients.profile_title') . ' — ' . $patient->name)

@section('content')
@php
    $canClinical = \App\Support\DentalPermissions::can(auth()->user(), 'clinical');
    $canConsents = \App\Support\DentalPermissions::can(auth()->user(), 'consents');
    $allergies = is_array($patientData?->allergies) ? array_values(array_filter($patientData->allergies)) : [];
    $activeMedicalFlags = isset($medicalHistory) && $medicalHistory ? $medicalHistory->activeFlags() : [];
    $highRiskConditions = array_keys(array_filter(\App\Models\Dental\DentalMedicalHistory::CONDITIONS, fn ($s) => $s === 'high'));
    $moderateConditions = array_keys(array_filter(\App\Models\Dental\DentalMedicalHistory::CONDITIONS, fn ($s) => $s === 'moderate'));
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
                @foreach($activeMedicalFlags as $flag)
                    @php $isHigh = (\App\Models\Dental\DentalMedicalHistory::CONDITIONS[$flag] ?? 'moderate') === 'high'; @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $isHigh ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-900' }}">
                        {{ __('dental.medical_intake.conditions.' . $flag) }}
                    </span>
                @endforeach
            </div>
            <p class="text-xs text-slate-500">
                {{ $patient->phone ?: '—' }}
                @if($patient->date_of_birth) • {{ $patient->date_of_birth->format('Y-m-d') }} @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($canConsents)
                <a href="{{ route('dental.consents.index', $patient) }}"
                   class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-semibold">
                    {{ __('dental.consents.title') }}
                    @if(($consentsSummary['total'] ?? 0) > 0)
                        <span class="ms-1 px-1.5 py-0.5 rounded-full bg-primary-50 text-primary-700 text-[11px] font-bold">
                            {{ $consentsSummary['signed'] }}/{{ $consentsSummary['total'] }}
                        </span>
                    @endif
                </a>
            @endif
            @if($canClinical)
                <a href="{{ route('dental.perio.index', $patient) }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-semibold">
                    {{ __('dental.perio.title') }}
                </a>
                <a href="{{ route('dental.specialty-sheets.index', $patient) }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-semibold">
                    {{ __('dental.specialty_sheets.title') }}
                </a>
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
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900">{{ __('dental.medical_intake.title') }}</h3>
                <p class="text-xs text-slate-500">{{ __('dental.medical_intake.subtitle') }}</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $medicalHistory?->reviewed_at ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                @if($medicalHistory?->reviewed_at)
                    {{ __('dental.medical_intake.reviewed_at') }}: {{ $medicalHistory->reviewed_at->format('Y-m-d H:i') }}
                @else
                    {{ __('dental.medical_intake.not_reviewed') }}
                @endif
            </span>
        </div>

        <div class="rounded-xl border border-primary-200 bg-primary-50/50 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="min-w-0">
                <p class="font-bold text-primary-900">{{ __('dental.medical_intake.intake_link') }}</p>
                @if(!empty($intakeLink))
                    <p class="text-slate-600 break-all mt-0.5">{{ $intakeLink }}</p>
                @endif
                <p class="text-[11px] text-slate-500">{{ __('dental.medical_intake.link_expires') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if(!empty($intakeLink))
                    <a href="{{ $intakeLink }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white font-semibold">
                        {{ __('dental.medical_intake.open_intake_form') }}
                    </a>
                    @if(!empty($whatsappIntakeLink))
                        <a href="{{ $whatsappIntakeLink }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">
                            {{ __('dental.medical_intake.whatsapp_share') }}
                        </a>
                    @endif
                @endif
                <form method="POST" action="{{ route('dental.patients.intake-link', $patient) }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold">
                        {{ __('dental.medical_intake.share_intake_link') }}
                    </button>
                </form>
            </div>
        </div>

        <form method="POST" action="{{ route('dental.patients.medical-history.update', $patient) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-xl border border-rose-200 bg-rose-50/40 p-4 space-y-2">
                    <h4 class="text-xs font-bold text-rose-800 uppercase">{{ __('dental.medical_intake.high_risk') }}</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($highRiskConditions as $key)
                            <label class="flex items-center gap-2 text-xs text-slate-800">
                                <input type="checkbox" name="conditions[]" value="{{ $key }}"
                                       {{ in_array($key, $activeMedicalFlags, true) ? 'checked' : '' }}
                                       class="rounded border-rose-300 text-rose-600">
                                <span>{{ __('dental.medical_intake.conditions.' . $key) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4 space-y-2">
                    <h4 class="text-xs font-bold text-amber-800 uppercase">{{ __('dental.medical_intake.general_conditions') }}</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($moderateConditions as $key)
                            <label class="flex items-center gap-2 text-xs text-slate-800">
                                <input type="checkbox" name="conditions[]" value="{{ $key }}"
                                       {{ in_array($key, $activeMedicalFlags, true) ? 'checked' : '' }}
                                       class="rounded border-amber-300 text-amber-600">
                                <span>{{ __('dental.medical_intake.conditions.' . $key) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-rose-700 mb-1">{{ __('dental.patients.allergies') }}</label>
                    <input type="text" name="allergies_text" value="{{ $medicalHistory?->allergies_text ?? implode(', ', $allergies) }}" placeholder="{{ __('dental.patients.allergies_placeholder') }}" class="w-full rounded-xl border-rose-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.medical_intake.emergency_contact_name') }}</label>
                    <input type="text" name="emergency_contact_name" value="{{ $medicalHistory?->emergency_contact_name }}" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.medical_intake.emergency_contact_phone') }}</label>
                    <input type="text" name="emergency_contact_phone" value="{{ $medicalHistory?->emergency_contact_phone }}" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.medical_intake.physician_name') }}</label>
                    <input type="text" name="physician_name" value="{{ $medicalHistory?->physician_name }}" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.patients.medications') }}</label>
                    <input type="text" name="current_medications" value="{{ $medicalHistory?->current_medications ?? $patientData?->medication_history }}" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.patients.notes') }}</label>
                <textarea name="notes" rows="2" class="w-full rounded-xl border-slate-200 text-sm">{{ $medicalHistory?->notes }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                    {{ __('dental.medical_intake.save_review') }}
                </button>
            </div>
        </form>
    </div>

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
                                @if($item->tooth_number)
                                    <span class="absolute top-2 start-2 px-1.5 py-0.5 rounded bg-primary-600 text-white text-[10px] font-bold shadow">#{{ $item->tooth_number }}</span>
                                @endif
                                <a href="{{ route('dental.patients.media.annotate', [$patient, $item]) }}"
                                   class="absolute bottom-7 end-2 px-2 py-0.5 rounded bg-slate-900/85 hover:bg-slate-900 text-white text-[10px] font-semibold shadow">
                                    {{ __('dental.media_annotate.open_btn') }}
                                    @if(!empty($item->annotations)) ({{ count($item->annotations) }}) @endif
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
                    <input type="number" name="tooth_number" placeholder="{{ __('dental.chart.tooth') }} (FDI)" class="w-20 rounded-xl border-slate-200 text-xs">
                    <select name="appointment_id" class="rounded-xl border-slate-200 text-xs">
                        <option value="">{{ __('dental.patients.no_visit') }}</option>
                        @foreach($patientAppointments ?? [] as $apt)
                            <option value="{{ $apt->id }}">{{ $apt->appointment_date?->format('Y-m-d H:i') }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="title" placeholder="{{ __('dental.patients.media_title_placeholder') }}" class="rounded-xl border-slate-200 text-xs flex-1 min-w-[120px]">
                    <input type="file" name="file" accept="image/*" required class="text-xs">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                        {{ __('dental.patients.upload_media') }}
                    </button>
                </form>
            </div>

            {{-- DICOM / CBCT Imaging --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ __('dental.patients.dicom_section') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('dental.patients.dicom_hint') }}</p>
                </div>
                @if(($dicomMedia ?? collect())->isEmpty())
                    <p class="text-xs text-slate-400">{{ __('dental.patients.no_dicom') }}</p>
                @else
                    <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                        @foreach($dicomMedia as $dicom)
                            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-900">{{ $dicom->title ?: ($dicom->media_type.' #'.$dicom->id) }}</span>
                                    <span class="ms-1.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold uppercase text-[10px]">{{ $dicom->media_type }}</span>
                                    @if($dicom->tooth_number)
                                        <span class="ms-1 px-1.5 py-0.5 rounded bg-primary-50 text-primary-700 font-bold text-[10px]">#{{ $dicom->tooth_number }}</span>
                                    @endif
                                    @if($dicom->appointment)
                                        <span class="ms-2 text-slate-500">{{ __('dental.patients.visit_link') }}: {{ $dicom->appointment->appointment_date?->format('Y-m-d') }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ $dicom->url }}" class="text-primary-700 font-semibold hover:underline">{{ __('dental.patients.dicom_download') }}</a>
                                    <form method="POST" action="{{ route('dental.patients.media.destroy', [$patient, $dicom]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 hover:bg-rose-100 font-bold">×</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('dental.patients.media.store', $patient) }}" enctype="multipart/form-data"
                      class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                    @csrf
                    <input type="hidden" name="upload_mode" value="dicom">
                    <select name="media_type" class="rounded-xl border-slate-200 text-xs">
                        <option value="dicom">DICOM</option>
                        <option value="cbct">CBCT</option>
                    </select>
                    <input type="number" name="tooth_number" placeholder="{{ __('dental.chart.tooth') }} (FDI)" class="w-20 rounded-xl border-slate-200 text-xs">
                    <select name="appointment_id" class="rounded-xl border-slate-200 text-xs">
                        <option value="">{{ __('dental.patients.no_visit') }}</option>
                        @foreach($patientAppointments ?? [] as $apt)
                            <option value="{{ $apt->id }}">{{ $apt->appointment_date?->format('Y-m-d H:i') }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="title" placeholder="{{ __('dental.patients.media_title_placeholder') }}" class="rounded-xl border-slate-200 text-xs flex-1 min-w-[120px]">
                    <input type="file" name="file" accept=".dcm,.dicom,.zip" required class="text-xs">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                        {{ __('dental.patients.upload_dicom') }}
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
                                    <span class="ms-1.5 px-1.5 py-0.5 rounded bg-primary-50 text-primary-700 font-semibold uppercase text-[10px]">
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
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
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
