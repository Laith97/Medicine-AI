@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
    $methodKey = ($installment->payment_method === 'card') ? 'card' : 'cash';
    $currency = $clinic->currency ?: 'USD';
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('dental.receipt.title', [], $activeLocale) }} {{ $installment->receipt_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #0f172a;
            margin: 24px;
            direction: {{ $isRtl ? 'rtl' : 'ltr' }};
            text-align: {{ $isRtl ? 'right' : 'left' }};
        }
        .header { border-bottom: 2px solid #DE6262; padding-bottom: 12px; margin-bottom: 18px; }
        .clinic { font-size: 18px; font-weight: bold; color: #0f172a; }
        .muted { color: #64748b; font-size: 11px; }
        .row { margin-bottom: 8px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table th, .table td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        .table th { background: #f1f5f9; font-size: 11px; color: #475569; }
        .total { font-size: 14px; font-weight: bold; color: #047857; }
        .footer { margin-top: 28px; padding-top: 12px; border-top: 1px dashed #cbd5e1; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="clinic">{{ $clinic->name }}</div>
        <div class="muted">{{ $clinic->address }} {{ $clinic->phone ? '• ' . $clinic->phone : '' }}</div>
        <div style="margin-top: 8px; font-weight: bold;">
            {{ __('dental.receipt.title', [], $activeLocale) }} #{{ $installment->receipt_number ?: $installment->id }}
        </div>
    </div>

    <div class="row"><strong>{{ __('dental.receipt.patient', [], $activeLocale) }}:</strong> {{ $installment->patient?->name }}</div>
    <div class="row"><strong>{{ __('dental.receipt.phone', [], $activeLocale) }}:</strong> {{ $installment->patient?->phone ?: '-' }}</div>
    <div class="row"><strong>{{ __('dental.receipt.date_paid', [], $activeLocale) }}:</strong> {{ $installment->paid_at?->format('Y-m-d H:i') ?: now()->format('Y-m-d H:i') }}</div>
    <div class="row"><strong>{{ __('dental.receipt.payment_method', [], $activeLocale) }}:</strong> {{ __('dental.receipt.' . $methodKey, [], $activeLocale) }}</div>

    <table class="table">
        <thead>
            <tr>
                <th>{{ __('dental.receipt.description', [], $activeLocale) }}</th>
                <th>{{ __('dental.receipt.due_amount', [], $activeLocale) }}</th>
                <th>{{ __('dental.receipt.paid_amount', [], $activeLocale) }}</th>
                <th>{{ __('dental.receipt.remaining', [], $activeLocale) }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    {{ $installment->treatmentPlan?->title ?: __('dental.receipt.treatment_fallback', [], $activeLocale) }}<br>
                    <span class="muted">{{ __('dental.receipt.installment_of', ['num' => $installment->installment_number, 'total' => $installment->total_installments], $activeLocale) }}</span>
                </td>
                <td>{{ number_format((float) $installment->total_amount, 2) }} {{ $currency }}</td>
                <td class="total">{{ number_format((float) $installment->paid_amount, 2) }} {{ $currency }}</td>
                <td>{{ number_format($installment->remaining_amount, 2) }} {{ $currency }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        {{ __('dental.receipt.thank_you', ['clinic' => $clinic->name], $activeLocale) }}
        @if($clinic->google_review_url)
            <br>{{ __('dental.receipt.google_review', [], $activeLocale) }}: {{ $clinic->google_review_url }}
        @endif
    </div>
</body>
</html>
