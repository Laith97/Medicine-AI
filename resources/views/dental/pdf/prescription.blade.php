@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
    $allergies = is_array($patientData?->allergies) ? array_values(array_filter($patientData->allergies)) : [];
    $redFlags = isset($medicalHistory) && $medicalHistory ? $medicalHistory->activeFlags() : [];
    $items = ($prescriptions ?? collect([$prescription]));
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('dental.prescriptions.rx_title', [], $activeLocale) }} #{{ $prescription->id }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 20px;
            direction: {{ $isRtl ? 'rtl' : 'ltr' }};
            text-align: {{ $isRtl ? 'right' : 'left' }};
        }
        .header {
            border-bottom: 2px solid #DE6262;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .clinic { font-size: 16px; font-weight: bold; color: #0f172a; }
        .muted { color: #64748b; font-size: 10px; }
        .rx-symbol { font-size: 20px; font-weight: bold; color: #DE6262; margin: 10px 0 6px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .meta td { padding: 6px 8px; font-size: 10px; vertical-align: top; }
        .allergy {
            margin-bottom: 12px;
            padding: 7px 10px;
            border: 1px solid #fecdd3;
            background: #fff1f2;
            color: #9f1239;
            font-size: 10px;
            font-weight: bold;
        }
        .med-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .med-table th, .med-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            text-align: {{ $isRtl ? 'right' : 'left' }};
            vertical-align: top;
        }
        .med-table th { background: #f1f5f9; font-size: 10px; color: #334155; }
        .med-name { font-weight: bold; font-size: 12px; color: #0f172a; }
        .sig-row { margin-top: 28px; width: 100%; }
        .sig-box { border-top: 1px solid #94a3b8; width: 180px; padding-top: 4px; font-size: 10px; color: #475569; text-align: center; }
        .footer { margin-top: 20px; padding-top: 8px; border-top: 1px dashed #cbd5e1; font-size: 9px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="clinic">{{ $clinic->name }}</div>
        <div class="muted">{{ $clinic->address }}{{ ($clinic->address && $clinic->phone) ? ' • ' : '' }}{{ $clinic->phone }}</div>
        <div style="margin-top: 6px; font-weight: bold; color: #DE6262;">
            {{ __('dental.prescriptions.rx_title', [], $activeLocale) }} #{{ $prescription->id }}
        </div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 55%;">
                <strong>{{ __('dental.receipt.patient', [], $activeLocale) }}:</strong> {{ $patient?->name ?: '-' }}<br>
                <strong>{{ __('dental.receipt.phone', [], $activeLocale) }}:</strong> {{ $patient?->phone ?: '-' }}
                @if($patient?->date_of_birth)
                    <br><strong>{{ __('dental.patients.dob', [], $activeLocale) }}:</strong> {{ $patient->date_of_birth->format('Y-m-d') }}
                @endif
            </td>
            <td style="width: 45%;">
                <strong>{{ __('dental.common.dr_prefix', [], $activeLocale) }} {{ $doctorUser?->name ?: '-' }}</strong>
                @if($doctorProfile?->specialty?->name)
                    <br><span class="muted">{{ $doctorProfile->specialty->name }}</span>
                @endif
                @if($doctorProfile?->license_number)
                    <br><strong>{{ __('dental.prescriptions.license_no', [], $activeLocale) }}:</strong> {{ $doctorProfile->license_number }}
                @endif
                <br><strong>{{ __('dental.appointments.date', [], $activeLocale) }}:</strong> {{ ($prescription->created_at ?? now())->format('Y-m-d') }}
            </td>
        </tr>
    </table>

    @if(!empty($allergies) || !empty($redFlags))
        <div class="allergy">
            @if(!empty($allergies))
                <div>{{ __('dental.prescriptions.allergy_warning', [], $activeLocale) }}: {{ implode(', ', $allergies) }}</div>
            @endif
            @if(!empty($redFlags))
                <div style="margin-top: {{ !empty($allergies) ? '3px' : '0' }};">
                    {{ __('dental.medical_intake.alert_banner', [], $activeLocale) }}:
                    {{ collect($redFlags)->map(fn ($k) => __('dental.medical_intake.conditions.' . $k, [], $activeLocale))->implode(', ') }}
                </div>
            @endif
        </div>
    @endif

    <div class="rx-symbol">℞ {{ __('dental.prescriptions.prescribed_medications', [], $activeLocale) }}</div>

    <table class="med-table">
        <thead>
            <tr>
                <th>{{ __('dental.prescriptions.medication', [], $activeLocale) }}</th>
                <th>{{ __('dental.prescriptions.dosage', [], $activeLocale) }}</th>
                <th>{{ __('dental.prescriptions.frequency', [], $activeLocale) }}</th>
                <th>{{ __('dental.prescriptions.duration', [], $activeLocale) }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $rx)
                <tr>
                    <td>
                        <div class="med-name">{{ $rx->medication_name }}</div>
                        @if($rx->route || $rx->form)
                            <div class="muted">{{ collect([$rx->route, $rx->form])->filter()->implode(' / ') }}</div>
                        @endif
                        @if($rx->quantity || $rx->refills)
                            <div class="muted">
                                @if($rx->quantity) {{ __('dental.prescriptions.quantity', [], $activeLocale) }}: {{ $rx->quantity }} @endif
                                @if($rx->refills) • {{ __('dental.prescriptions.refills', [], $activeLocale) }}: {{ $rx->refills }} @endif
                            </div>
                        @endif
                        @if($rx->indication)
                            <div class="muted">{{ __('dental.prescriptions.indication', [], $activeLocale) }}: {{ $rx->indication }}</div>
                        @endif
                        @if($rx->instructions)
                            <div style="margin-top: 3px; font-size: 10px;">{{ $rx->instructions }}</div>
                        @endif
                    </td>
                    <td>{{ $rx->dosage }}</td>
                    <td>{{ $rx->frequency }}</td>
                    <td>{{ $rx->duration }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="sig-row">
        <tr>
            <td></td>
            <td style="width: 190px;">
                <div class="sig-box">
                    {{ __('dental.prescriptions.signature', [], $activeLocale) }}<br>
                    <strong>{{ __('dental.common.dr_prefix', [], $activeLocale) }} {{ $doctorUser?->name ?: '' }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        {{ $clinic->name }} {{ $clinic->phone ? '• ' . $clinic->phone : '' }}
    </div>
</body>
</html>
