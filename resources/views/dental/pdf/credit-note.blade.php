@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
    $currency = $clinic->currency ?: 'USD';
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('dental.receipt.credit_note_title', [], $activeLocale) }} — {{ $creditNote->credit_note_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 24px; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        .header { border-bottom: 2px solid #DE6262; padding-bottom: 10px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; color: #DE6262; }
        .muted { color: #64748b; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        td, th { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        th { background: #f1f5f9; font-size: 10px; color: #334155; width: 36%; }
        .amount { font-size: 20px; font-weight: bold; color: #be123c; margin-top: 14px; }
    </style>
</head>
<body>
    <div class="header">
        <strong>{{ $clinic->name }}</strong>
        <div class="title">{{ __('dental.receipt.credit_note_title', [], $activeLocale) }}</div>
        <div class="muted">{{ $creditNote->credit_note_number }} | {{ $creditNote->issued_at?->format('Y-m-d H:i') }}</div>
    </div>

    <table>
        <tr>
            <th>{{ __('dental.receipt.patient', [], $activeLocale) }}</th>
            <td>{{ $creditNote->patient?->name ?? '—' }}</td>
        </tr>
        <tr>
            <th>{{ __('dental.receipt.phone', [], $activeLocale) }}</th>
            <td>{{ $creditNote->patient?->phone ?: '—' }}</td>
        </tr>
        <tr>
            <th>{{ __('dental.receipt.description', [], $activeLocale) }}</th>
            <td>{{ $creditNote->installment?->description ?: __('dental.finance.installment_label', ['num' => $creditNote->installment?->installment_number ?? 1, 'total' => $creditNote->installment?->total_installments ?? 1], $activeLocale) }}</td>
        </tr>
        <tr>
            <th>{{ __('dental.finance.refund_reason', [], $activeLocale) }}</th>
            <td>{{ $creditNote->reason ?: '—' }}</td>
        </tr>
        <tr>
            <th>{{ __('dental.receipt.refunded_to', [], $activeLocale) }}</th>
            <td>{{ $creditNote->issuer?->name ?: '—' }}</td>
        </tr>
    </table>

    <div class="amount">{{ __('dental.finance.total_refunded', [], $activeLocale) }}: {{ number_format((float) $creditNote->amount, 2) }} {{ $currency }}</div>

    <p class="muted" style="margin-top: 18px;">{{ __('dental.receipt.credit_note_note', [], $activeLocale) }}</p>
</body>
</html>
