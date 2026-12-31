@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
    $measurements = $exam->measurements ?? [];
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('dental.perio.title', [], $activeLocale) }} #{{ $exam->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; margin: 16px; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        .header { border-bottom: 2px solid #DE6262; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 14px; font-weight: bold; color: #DE6262; }
        .kpis { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpis td { border: 1px solid #cbd5e1; padding: 6px; background: #f8fafc; text-align: center; }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.grid th, table.grid td { border: 1px solid #cbd5e1; padding: 3px; text-align: center; font-size: 8px; }
        table.grid th { background: #0f172a; color: #fff; }
        .warn { background: #fef3c7; font-weight: bold; }
        .crit { background: #fee2e2; color: #991b1b; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <strong>{{ $clinic->name }}</strong> — <span class="title">{{ __('dental.perio.title', [], $activeLocale) }}</span><br>
        {{ __('dental.receipt.patient', [], $activeLocale) }}: {{ $exam->patient?->name }} |
        {{ __('dental.common.dr_prefix', [], $activeLocale) }} {{ $exam->doctor?->user?->name ?: '-' }} |
        {{ $exam->recorded_at?->format('Y-m-d H:i') }}
    </div>

    <table class="kpis">
        <tr>
            <td><strong>{{ __('dental.perio.bop', [], $activeLocale) }}</strong><br>{{ number_format((float) $exam->bop_percentage, 1) }}%</td>
            <td><strong>{{ __('dental.perio.plaque', [], $activeLocale) }}</strong><br>{{ number_format((float) $exam->plaque_percentage, 1) }}%</td>
            <td><strong>{{ __('dental.perio.max_depth', [], $activeLocale) }}</strong><br>{{ $exam->max_depth_mm }} mm</td>
            <td><strong>{{ __('dental.perio.sites_ge_4', [], $activeLocale) }}</strong><br>{{ $exam->sites_ge_4mm }}</td>
            <td><strong>{{ __('dental.perio.sites_ge_6', [], $activeLocale) }}</strong><br>{{ $exam->sites_ge_6mm }}</td>
        </tr>
    </table>

    @foreach([__('dental.chart.upper_jaw', [], $activeLocale) => $upperTeeth, __('dental.chart.lower_jaw', [], $activeLocale) => $lowerTeeth] as $label => $teeth)
        <div style="font-weight:bold; margin:6px 0 3px;">{{ $label }}</div>
        <table class="grid">
            <thead>
                <tr>
                    <th>{{ __('dental.chart.tooth', [], $activeLocale) }}</th>
                    @foreach($teeth as $t) <th>#{{ $t }}</th> @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>B PD</strong></td>
                    @foreach($teeth as $t)
                        @php $vals = $measurements[(string)$t]['pd_b'] ?? [0,0,0]; $mx = max($vals); @endphp
                        <td class="{{ $mx >= 6 ? 'crit' : ($mx >= 4 ? 'warn' : '') }}">{{ implode('/', $vals) }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td><strong>L PD</strong></td>
                    @foreach($teeth as $t)
                        @php $vals = $measurements[(string)$t]['pd_l'] ?? [0,0,0]; $mx = max($vals); @endphp
                        <td class="{{ $mx >= 6 ? 'crit' : ($mx >= 4 ? 'warn' : '') }}">{{ implode('/', $vals) }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td><strong>BOP</strong></td>
                    @foreach($teeth as $t)
                        @php $bCount = count(array_filter($measurements[(string)$t]['bop'] ?? [])); @endphp
                        <td>{{ $bCount > 0 ? $bCount.'/6' : '-' }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td><strong>Mob/Fur</strong></td>
                    @foreach($teeth as $t)
                        @php $m = $measurements[(string)$t]['mobility'] ?? 0; $f = $measurements[(string)$t]['furcation'] ?? 0; @endphp
                        <td>{{ ($m || $f) ? "{$m}/{$f}" : '-' }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    @endforeach

    @if($exam->notes)
        <div style="margin-top:8px;"><strong>{{ __('dental.chart.notes', [], $activeLocale) }}:</strong> {{ $exam->notes }}</div>
    @endif
</body>
</html>
