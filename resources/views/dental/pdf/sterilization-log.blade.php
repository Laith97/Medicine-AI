@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('dental.operations.tab_sterilization', [], $activeLocale) }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; margin: 18px; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        .header { border-bottom: 2px solid #DE6262; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        th { background: #0f172a; color: #fff; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <strong>{{ $clinic->name }}</strong> — {{ __('dental.operations.tab_sterilization', [], $activeLocale) }}
        ({{ $from->format('Y-m-d') }} — {{ $to->format('Y-m-d') }})
    </div>
    <table>
        <thead>
            <tr>
                <th>{{ __('dental.operations.date', [], $activeLocale) }}</th>
                <th>{{ __('dental.operations.autoclave', [], $activeLocale) }}</th>
                <th>{{ __('dental.operations.cycle_number', [], $activeLocale) }}</th>
                <th>{{ __('dental.operations.temp_pressure_min', [], $activeLocale) }}</th>
                <th>{{ __('dental.operations.load_contents', [], $activeLocale) }}</th>
                <th>{{ __('dental.operations.chemical', [], $activeLocale) }}</th>
                <th>{{ __('dental.operations.biological', [], $activeLocale) }}</th>
                <th>{{ __('dental.operations.status', [], $activeLocale) }}</th>
                <th>{{ __('dental.operations.operator', [], $activeLocale) }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($logs as $log)
                @php
                    $statusKey = 'dental.operations.statuses.' . $log->status;
                    $statusLabel = \Illuminate\Support\Facades\Lang::has($statusKey) ? __($statusKey, [], $activeLocale) : $log->status;
                @endphp
                <tr>
                    <td>{{ $log->sterilized_at?->format('Y-m-d H:i') }}</td>
                    <td>{{ $log->autoclave_name }}</td>
                    <td>{{ $log->cycle_number }}</td>
                    <td>{{ $log->temperature_c }}°C / {{ $log->pressure_bar }} bar / {{ $log->duration_minutes }}m</td>
                    <td>{{ $log->load_contents }}</td>
                    <td>{{ strtoupper($log->chemical_indicator) }}</td>
                    <td>{{ strtoupper($log->biological_indicator) }}</td>
                    <td><strong>{{ $statusLabel }}</strong></td>
                    <td>{{ $log->operator?->name ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
