@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
    $currency = $clinic->currency ?: 'USD';
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('dental.finance.closeout_title', [], $activeLocale) }} — {{ $report['date'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 24px; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        .header { border-bottom: 2px solid #DE6262; padding-bottom: 10px; margin-bottom: 16px; }
        .clinic { font-size: 18px; font-weight: bold; }
        .muted { color: #64748b; font-size: 10px; }
        h2 { font-size: 12px; margin: 16px 0 6px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        th { background: #f1f5f9; font-size: 10px; color: #334155; }
        .kpi td { text-align: center; background: #f8fafc; }
        .kpi-label { font-size: 9px; color: #64748b; }
        .kpi-val { font-size: 14px; font-weight: bold; margin-top: 3px; }
        .neg { color: #be123c; }
        .pos { color: #047857; }
    </style>
</head>
<body>
    <div class="header">
        <div class="clinic">{{ $clinic->name }}</div>
        <div style="margin-top: 4px; font-weight: bold; color: #DE6262;">
            {{ __('dental.finance.closeout_title', [], $activeLocale) }} — {{ $report['date'] }}
        </div>
        <div class="muted">{{ now()->format('Y-m-d H:i') }}</div>
    </div>

    <table class="kpi">
        <tr>
            <td>
                <div class="kpi-label">{{ __('dental.finance.gross_collected', [], $activeLocale) }}</div>
                <div class="kpi-val pos">{{ number_format($report['gross_collected'], 2) }} {{ $currency }}</div>
            </td>
            <td>
                <div class="kpi-label">{{ __('dental.finance.total_refunded', [], $activeLocale) }}</div>
                <div class="kpi-val neg">{{ number_format($report['total_refunded'], 2) }} {{ $currency }}</div>
            </td>
            <td>
                <div class="kpi-label">{{ __('dental.finance.net_collected', [], $activeLocale) }}</div>
                <div class="kpi-val">{{ number_format($report['net_collected'], 2) }} {{ $currency }}</div>
            </td>
        </tr>
    </table>

    <h2>{{ __('dental.finance.by_method', [], $activeLocale) }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('dental.finance.cash', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.card', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.bank_transfer', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.digital_wallet', [], $activeLocale) }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ number_format($report['by_method']['cash'], 2) }} {{ $currency }}</td>
                <td>{{ number_format($report['by_method']['card'], 2) }} {{ $currency }}</td>
                <td>{{ number_format($report['by_method']['bank_transfer'], 2) }} {{ $currency }}</td>
                <td>{{ number_format($report['by_method']['digital_wallet'] ?? 0, 2) }} {{ $currency }}</td>
            </tr>
        </tbody>
    </table>

    <h2>{{ __('dental.finance.by_collector', [], $activeLocale) }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('dental.staff.name', [], $activeLocale) }}</th>
                <th>{{ __('dental.analytics.count', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.cash', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.card', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.bank_transfer', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.digital_wallet', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.total_refunded', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.net_collected', [], $activeLocale) }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['by_collector'] as $row)
                <tr>
                    <td>{{ $row['collector_name'] }}</td>
                    <td>{{ $row['count'] }}</td>
                    <td>{{ number_format($row['cash'], 2) }}</td>
                    <td>{{ number_format($row['card'], 2) }}</td>
                    <td>{{ number_format($row['bank_transfer'], 2) }}</td>
                    <td>{{ number_format($row['digital_wallet'] ?? 0, 2) }}</td>
                    <td class="neg">{{ number_format($row['refunds'], 2) }}</td>
                    <td><strong>{{ number_format($row['net'], 2) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;" class="muted">{{ __('dental.finance.no_transactions', [], $activeLocale) }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ __('dental.finance.tab_payments', [], $activeLocale) }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('dental.appointments.time', [], $activeLocale) }}</th>
                <th>{{ __('dental.appointments.patient', [], $activeLocale) }}</th>
                <th>{{ __('dental.chart.status', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.payment_method', [], $activeLocale) }}</th>
                <th>{{ __('dental.finance.due_amount', [], $activeLocale) }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['transactions'] as $tx)
                @php
                    $isRefund = (float) $tx->amount < 0 || $tx->entry_type === 'refund';
                    $mKey = in_array($tx->payment_method, ['cash', 'card', 'bank_transfer', 'digital_wallet'], true) ? $tx->payment_method : 'cash';
                @endphp
                <tr>
                    <td>{{ $tx->paid_at?->format('H:i') }}</td>
                    <td>{{ $tx->patient?->name ?: '-' }}</td>
                    <td>{{ $isRefund ? __('dental.finance.entry_refund', [], $activeLocale) : __('dental.finance.entry_payment', [], $activeLocale) }}</td>
                    <td>{{ __('dental.finance.' . $mKey, [], $activeLocale) }}</td>
                    <td class="{{ $isRefund ? 'neg' : 'pos' }}">{{ number_format((float) $tx->amount, 2) }} {{ $currency }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;" class="muted">{{ __('dental.finance.no_transactions', [], $activeLocale) }}</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
