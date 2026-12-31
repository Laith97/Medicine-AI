@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $claim->claim_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 24px; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        .header { border-bottom: 2px solid #DE6262; padding-bottom: 10px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        th { background: #0f172a; color: #fff; font-size: 10px; }
        .totals td { background: #f8fafc; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <strong>{{ $clinic->name }}</strong> — {{ __('dental.claims.title', [], $activeLocale) }}<br>
        <strong>{{ $claim->claim_number }}</strong> | {{ __('dental.claims.statuses.' . $claim->status, [], $activeLocale) }}
    </div>

    <table>
        <tr>
            <td><strong>{{ __('dental.receipt.patient', [], $activeLocale) }}:</strong> {{ $claim->patient?->name }}</td>
            <td><strong>{{ __('dental.claims.payer_name', [], $activeLocale) }}:</strong> {{ $claim->payer_name }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('dental.claims.policy_number', [], $activeLocale) }}:</strong> {{ $claim->policy_number }}</td>
            <td><strong>{{ __('dental.claims.member_id', [], $activeLocale) }}:</strong> {{ $claim->member_id ?: '—' }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('dental.claims.coverage_limit', [], $activeLocale) }}:</strong> {{ $claim->coverage_limit !== null ? number_format((float) $claim->coverage_limit, 2) : '—' }}</td>
            <td><strong>{{ __('dental.claims.coinsurance_pct', [], $activeLocale) }}:</strong> {{ $claim->coinsurance_pct !== null ? number_format((float) $claim->coinsurance_pct, 2).'%' : '—' }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('dental.claims.pre_auth_number', [], $activeLocale) }}:</strong> {{ $claim->pre_auth_number ?: '—' }}</td>
            <td><strong>{{ __('dental.claims.pre_auth_status', [], $activeLocale) }}:</strong> {{ __('dental.claims.pre_auth_statuses.' . ($claim->pre_auth_status ?? 'not_required'), [], $activeLocale) }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>FDI</th>
                <th>CDT</th>
                <th>{{ __('dental.finance.description', [], $activeLocale) }}</th>
                <th>{{ __('dental.claims.fee', [], $activeLocale) }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($claim->items ?? [] as $item)
                <tr>
                    <td>{{ !empty($item['tooth_number']) ? '#'.$item['tooth_number'] : '—' }}</td>
                    <td>{{ $item['cdt_code'] ?? '—' }}</td>
                    <td>{{ $item['description'] ?? '—' }}</td>
                    <td>{{ number_format((float) ($item['fee'] ?? 0), 2) }}</td>
                </tr>
            @endforeach
            <tr class="totals">
                <td colspan="3">{{ __('dental.claims.billed', [], $activeLocale) }}</td>
                <td>{{ number_format((float) $claim->billed_amount, 2) }}</td>
            </tr>
            <tr class="totals">
                <td colspan="3">{{ __('dental.claims.covered', [], $activeLocale) }}</td>
                <td>{{ number_format((float) $claim->covered_amount, 2) }}</td>
            </tr>
            <tr class="totals">
                <td colspan="3">{{ __('dental.claims.patient_portion', [], $activeLocale) }}</td>
                <td>{{ number_format((float) $claim->patient_portion, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if($claim->denial_reason)
        <p style="margin-top:12px; color:#9f1239;"><strong>{{ __('dental.claims.reason', [], $activeLocale) }}:</strong> {{ $claim->denial_reason }}</p>
    @endif
</body>
</html>
