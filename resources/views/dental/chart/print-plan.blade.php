@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
    $currency = $payload['currency'] ?? ($clinic->currency ?: 'USD');
    $records = $payload['records'] ?? [];
    $findings = $payload['findings'] ?? [];
    $plan = $payload['plan'] ?? [];
    $summary = $payload['installments_summary'] ?? [];
    $allergies = $payload['patient']['allergies'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dental.print_plan.title', [], $activeLocale) }} — {{ $patient->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            background: #f1f5f9;
            color: #0F172A;
            font-family: {{ $isRtl ? "'Cairo', system-ui, sans-serif" : "'Plus Jakarta Sans', system-ui, sans-serif" }};
            direction: {{ $isRtl ? 'rtl' : 'ltr' }};
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary { background: #DE6262; color: #fff; }
        .btn-primary:hover { background: #d14545; }
        .btn-ghost { background: #fff; color: #0F172A; border-color: #cbd5e1; }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 18px;
            border-bottom: 3px solid #DE6262;
            margin-bottom: 22px;
        }
        .clinic-name { font-size: 22px; font-weight: 700; color: #0F172A; margin: 0 0 4px; }
        .muted { font-size: 12px; color: #64748b; }
        .doc-title { font-size: 16px; font-weight: 700; color: #DE6262; margin: 0; }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 22px;
        }
        .meta-label { font-size: 11px; color: #64748b; margin-bottom: 2px; }
        .meta-value { font-size: 13px; font-weight: 700; color: #0F172A; }
        .allergy-box {
            margin-bottom: 20px;
            padding: 10px 14px;
            border-radius: 10px;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #9f1239;
            font-size: 12px;
            font-weight: 600;
        }
        h2 {
            font-size: 14px;
            font-weight: 700;
            color: #0F172A;
            margin: 22px 0 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th, td {
            border: 1px solid #e2e8f0;
            padding: 9px 11px;
            text-align: {{ $isRtl ? 'right' : 'left' }};
            vertical-align: middle;
        }
        th {
            background: #0F172A;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
        }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
        }
        .badge-planned { background: #fef3c7; color: #92400e; }
        .badge-in_progress { background: #fee2e2; color: #991b1b; }
        .badge-completed { background: #d1fae5; color: #065f46; }
        .badge-finding { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; margin-inline-end: 6px; margin-bottom: 6px; }
        .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .summary-wrap {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
        }
        .summary-box {
            width: 300px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            background: #f8fafc;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            padding: 5px 0;
            color: #334155;
        }
        .summary-row.total {
            border-top: 2px solid #cbd5e1;
            margin-top: 6px;
            padding-top: 10px;
            font-size: 16px;
            font-weight: 700;
            color: #0F172A;
        }
        .summary-row.total .val { color: #DE6262; }
        .footer {
            margin-top: 28px;
            padding-top: 14px;
            border-top: 1px dashed #cbd5e1;
            font-size: 11px;
            color: #64748b;
            text-align: center;
        }
        .empty {
            padding: 18px;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            text-align: center;
            font-size: 13px;
            color: #64748b;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .dental-no-print { display: none !important; }
            .sheet { border: none; box-shadow: none; padding: 12px; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar dental-no-print">
        <a href="{{ route('dental.chart.show', $patient) }}" class="btn btn-ghost">
            ← {{ __('dental.print_plan.back_btn', [], $activeLocale) }}
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary">
            {{ __('dental.print_plan.print_btn', [], $activeLocale) }}
        </button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1 class="clinic-name">{{ $clinic->name }}</h1>
                @if($clinic->address || $clinic->phone)
                    <div class="muted">
                        {{ $clinic->address }}{{ ($clinic->address && $clinic->phone) ? ' • ' : '' }}{{ $clinic->phone }}
                    </div>
                @endif
            </div>
            <div style="text-align: {{ $isRtl ? 'left' : 'right' }};">
                <p class="doc-title">{{ __('dental.print_plan.title', [], $activeLocale) }}</p>
                <div class="muted">{{ now()->format('Y-m-d') }}</div>
            </div>
        </div>

        <div class="meta-grid">
            <div>
                <div class="meta-label">{{ __('dental.receipt.patient', [], $activeLocale) }}</div>
                <div class="meta-value">{{ $patient->name }}</div>
            </div>
            <div>
                <div class="meta-label">{{ __('dental.receipt.phone', [], $activeLocale) }}</div>
                <div class="meta-value">{{ $patient->phone ?: '—' }}</div>
            </div>
            <div>
                <div class="meta-label">{{ __('dental.patients.dob', [], $activeLocale) }}</div>
                <div class="meta-value">{{ $patient->date_of_birth?->format('Y-m-d') ?: '—' }}</div>
            </div>
        </div>

        @if(!empty($allergies))
            <div class="allergy-box">
                ⚠ {{ __('dental.today.allergy_prefix', [], $activeLocale) }}: {{ implode(', ', $allergies) }}
            </div>
        @endif

        @if(!empty($findings))
            <h2>{{ __('dental.print_plan.findings_title', [], $activeLocale) }}</h2>
            <div>
                @foreach($findings as $f)
                    <span class="badge badge-finding">
                        #{{ $f['tooth_number'] }} — {{ __('dental.findings.' . $f['finding_type'], [], $activeLocale) }}@if(!empty($f['surface'])) ({{ $f['surface'] }})@endif
                        @if(!empty($f['notes'])) · {{ $f['notes'] }}@endif
                    </span>
                @endforeach
            </div>
        @endif

        <div id="dental-3d-snapshot-box" style="display:none; margin: 18px 0 8px;">
            <h2 style="margin-top:0;">{{ __('dental.print_plan.chart_snapshot_title', [], $activeLocale) }}</h2>
            <div style="border:1px solid #cbd5e1; border-radius:12px; overflow:hidden; background:#0f172a; text-align:center;">
                <img id="dental-3d-snapshot-img" alt="3D Dental Chart" style="max-width:100%; max-height:300px; object-fit:contain; display:block; margin:0 auto;">
            </div>
        </div>

        <h2>{{ __('dental.print_plan.title', [], $activeLocale) }}</h2>
        @if(empty($records))
            <div class="empty">{{ __('dental.print_plan.no_items', [], $activeLocale) }}</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>{{ __('dental.print_plan.tooth', [], $activeLocale) }}</th>
                        <th>{{ __('dental.print_plan.procedure', [], $activeLocale) }}</th>
                        <th>{{ __('dental.print_plan.shade', [], $activeLocale) }}</th>
                        <th>{{ __('dental.print_plan.surface', [], $activeLocale) }}</th>
                        <th>{{ __('dental.print_plan.status', [], $activeLocale) }}</th>
                        <th>{{ __('dental.print_plan.price', [], $activeLocale) }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($records as $rec)
                        <tr>
                            <td class="num"><strong>#{{ $rec['tooth_number'] }}</strong></td>
                            <td>
                                {{ $rec['procedure_name'] }}
                                @if(!empty($rec['notes']))
                                    <div class="muted">{{ $rec['notes'] }}</div>
                                @endif
                            </td>
                            <td>{{ $rec['shade'] ?: '—' }}</td>
                            <td>{{ $rec['surface'] ?: '—' }}</td>
                            <td>
                                <span class="badge badge-{{ $rec['status'] }}">
                                    {{ __('dental.tooth_statuses.' . $rec['status'], [], $activeLocale) }}
                                </span>
                            </td>
                            <td class="num"><strong>{{ number_format((float) $rec['price'], 2) }} {{ $currency }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="summary-wrap">
            <div class="summary-box">
                <div class="summary-row">
                    <span>{{ __('dental.print_plan.subtotal', [], $activeLocale) }}</span>
                    <span class="num">{{ number_format((float) ($plan['total_amount'] ?? 0), 2) }} {{ $currency }}</span>
                </div>
                <div class="summary-row">
                    <span>{{ __('dental.print_plan.discount', [], $activeLocale) }}</span>
                    <span class="num">{{ number_format((float) ($plan['discount_amount'] ?? 0), 2) }} {{ $currency }}</span>
                </div>
                <div class="summary-row total">
                    <span>{{ __('dental.print_plan.net_total', [], $activeLocale) }}</span>
                    <span class="num val">{{ number_format((float) ($plan['net_total'] ?? $plan['net_amount'] ?? 0), 2) }} {{ $currency }}</span>
                </div>
                <div class="summary-row" style="color:#047857;">
                    <span>{{ __('dental.print_plan.paid', [], $activeLocale) }}</span>
                    <span class="num">{{ number_format((float) ($summary['paid_total'] ?? 0), 2) }} {{ $currency }}</span>
                </div>
                <div class="summary-row" style="color:#b45309;">
                    <span>{{ __('dental.print_plan.remaining', [], $activeLocale) }}</span>
                    <span class="num">{{ number_format((float) ($summary['remaining_total'] ?? 0), 2) }} {{ $currency }}</span>
                </div>
            </div>
        </div>

        <div class="footer">
            {{ __('dental.print_plan.footer_note', ['clinic' => $clinic->name], $activeLocale) }}
        </div>
    </div>
    <script>
        (function () {
            try {
                var raw = window.localStorage.getItem('dental_chart_snapshot_{{ $patient->id }}');
                if (!raw) return;
                var parsed = JSON.parse(raw);
                if (!parsed || typeof parsed.dataUrl !== 'string') return;
                if (parsed.dataUrl.indexOf('data:image/png;base64,') !== 0) return;
                if (typeof parsed.capturedAt === 'number' && Date.now() - parsed.capturedAt > 15 * 60 * 1000) return;
                var box = document.getElementById('dental-3d-snapshot-box');
                var img = document.getElementById('dental-3d-snapshot-img');
                if (box && img) {
                    img.src = parsed.dataUrl;
                    box.style.display = 'block';
                }
            } catch (e) {}
        })();
    </script>
</body>
</html>
