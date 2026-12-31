@php
    $isAr = ($locale ?? app()->getLocale()) === 'ar';
    $currency = $clinic->currency ?: 'USD';
@endphp
<!DOCTYPE html>
<html lang="{{ $isAr ? 'ar' : 'en' }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dental.finance.payment_link_title', [], $isAr ? 'ar' : 'en') }} — {{ $clinic->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f8fafc; color: #0f172a; padding: 24px; }
        .card { max-width: 560px; margin: 24px auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 28px; box-shadow: 0 10px 30px rgba(15,23,42,0.06); }
        .brand { border-bottom: 2px solid #DE6262; padding-bottom: 14px; margin-bottom: 18px; }
        .brand h1 { margin: 0; font-size: 20px; color: #0f172a; }
        .brand p { margin: 4px 0 0; color: #64748b; font-size: 13px; }
        .row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px dashed #e2e8f0; font-size: 14px; }
        .row:last-child { border-bottom: 0; }
        .label { color: #64748b; }
        .value { font-weight: 700; }
        .amount { font-size: 26px; font-weight: 800; color: #DE6262; margin: 16px 0 4px; }
        .muted { color: #64748b; font-size: 12px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; width: 100%; margin-top: 12px; padding: 12px 16px; border-radius: 12px; font-weight: 700; text-decoration: none; font-size: 14px; }
        .btn-wa { background: #16a34a; color: #fff; }
        .btn-ghost { border: 1px solid #cbd5e1; background: #fff; color: #0f172a; }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">
            <h1>{{ $clinic->name }}</h1>
            <p>{{ __('dental.finance.payment_link_title', [], $isAr ? 'ar' : 'en') }}</p>
        </div>

        <div class="row">
            <span class="label">{{ __('dental.receipt.patient', [], $isAr ? 'ar' : 'en') }}</span>
            <span class="value">{{ $installment->patient?->name }}</span>
        </div>
        <div class="row">
            <span class="label">{{ __('dental.receipt.description', [], $isAr ? 'ar' : 'en') }}</span>
            <span class="value">{{ $installment->description ?: __('dental.finance.installment_label', ['num' => $installment->installment_number, 'total' => $installment->total_installments], $isAr ? 'ar' : 'en') }}</span>
        </div>
        <div class="row">
            <span class="label">{{ __('dental.receipt.due_amount', [], $isAr ? 'ar' : 'en') }}</span>
            <span class="value">{{ number_format((float) $installment->total_amount, 2) }} {{ $currency }}</span>
        </div>
        <div class="row">
            <span class="label">{{ __('dental.receipt.paid_amount', [], $isAr ? 'ar' : 'en') }}</span>
            <span class="value">{{ number_format((float) $installment->paid_amount, 2) }} {{ $currency }}</span>
        </div>

        <div class="amount">{{ number_format($installment->remaining_amount, 2) }} {{ $currency }}</div>
        <p class="muted">{{ __('dental.finance.remaining', [], $isAr ? 'ar' : 'en') }}</p>

        @if($installment->remaining_amount > 0)
            @if($waClinicUrl)
                <a href="{{ $waClinicUrl }}" target="_blank" rel="noopener" class="btn btn-wa">
                    {{ __('dental.finance.pay_via_whatsapp', [], $isAr ? 'ar' : 'en') }}
                </a>
            @endif
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $clinic->whatsapp_phone) }}" target="_blank" rel="noopener" class="btn btn-ghost">
                {{ __('dental.finance.contact_clinic', [], $isAr ? 'ar' : 'en') }}
            </a>
        @else
            <p class="muted">{{ __('dental.installment_statuses.paid', [], $isAr ? 'ar' : 'en') }} — {{ __('dental.finance.payment_link_paid', [], $isAr ? 'ar' : 'en') }}</p>
        @endif
    </div>
</body>
</html>
