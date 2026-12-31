@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $consent->title }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 28px;
            direction: {{ $isRtl ? 'rtl' : 'ltr' }};
            text-align: {{ $isRtl ? 'right' : 'left' }};
        }
        .header {
            border-bottom: 2px solid #DE6262;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }
        .clinic { font-size: 17px; font-weight: bold; color: #0f172a; }
        .doc-title { font-size: 14px; font-weight: bold; color: #DE6262; margin-top: 6px; }
        .muted { color: #64748b; font-size: 10px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 18px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .meta td { padding: 8px 10px; font-size: 10px; vertical-align: top; }
        .body-box { line-height: 1.7; font-size: 11px; margin-bottom: 26px; white-space: pre-line; }
        .sig-table { width: 100%; border-collapse: collapse; border-top: 1px solid #cbd5e1; padding-top: 14px; margin-top: 20px; }
        .sig-table td { padding-top: 14px; vertical-align: top; }
        .sig-frame {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 8px;
            text-align: center;
            height: 90px;
        }
        .sig-frame img { max-height: 82px; max-width: 240px; }
        .status {
            display: inline-block;
            padding: 3px 8px;
            font-size: 9px;
            font-weight: bold;
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
        }
        .footer { margin-top: 28px; padding-top: 8px; border-top: 1px dashed #cbd5e1; font-size: 9px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="clinic">{{ $clinic->name }}</div>
        <div class="muted">{{ $clinic->address }}{{ ($clinic->address && $clinic->phone) ? ' • ' : '' }}{{ $clinic->phone }}</div>
        <div class="doc-title">{{ $consent->title }}</div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 50%;">
                <strong>{{ __('dental.receipt.patient', [], $activeLocale) }}:</strong> {{ $consent->patient?->name ?: '-' }}<br>
                <strong>{{ __('dental.receipt.phone', [], $activeLocale) }}:</strong> {{ $consent->patient?->phone ?: '-' }}
            </td>
            <td style="width: 50%;">
                <strong>{{ __('dental.common.dr_prefix', [], $activeLocale) }} {{ $consent->doctor?->user?->name ?: '-' }}</strong><br>
                <strong>{{ __('dental.appointments.date', [], $activeLocale) }}:</strong> {{ ($consent->created_at ?? now())->format('Y-m-d H:i') }}<br>
                <span class="status">{{ __('dental.consents.status_' . $consent->status, [], $activeLocale) }}</span>
            </td>
        </tr>
    </table>

    <div class="body-box">{{ $consent->body }}</div>

    <table class="sig-table">
        <tr>
            <td style="width: 52%;">
                <strong>{{ __('dental.consents.signer_name', [], $activeLocale) }}:</strong> {{ $consent->signer_name ?: '____________________' }}<br>
                <strong>{{ __('dental.consents.signer_relationship', [], $activeLocale) }}:</strong>
                {{ $consent->signer_relationship ? __('dental.consents.rel_' . $consent->signer_relationship, [], $activeLocale) : '—' }}<br>
                <strong>{{ __('dental.consents.signed_at', [], $activeLocale) }}:</strong>
                {{ $consent->signed_at ? $consent->signed_at->format('Y-m-d H:i:s') : '—' }}
                @if($consent->signed_ip)
                    <br><span class="muted">IP: {{ $consent->signed_ip }}</span>
                @endif
            </td>
            <td style="width: 48%;">
                <div class="sig-frame">
                    @if($consent->signature_data)
                        <img src="{{ $consent->signature_data }}" alt="Signature">
                    @else
                        <span class="muted">{{ __('dental.consents.status_pending', [], $activeLocale) }}</span>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        {{ $clinic->name }} • {{ __('dental.consents.title', [], $activeLocale) }} #{{ $consent->id }}
    </div>
</body>
</html>
