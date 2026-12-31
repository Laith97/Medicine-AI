@php
    $activeLocale = in_array($locale ?? app()->getLocale(), ['en', 'ar'], true) ? ($locale ?? app()->getLocale()) : 'en';
    $isRtl = $activeLocale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $sheet->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 24px; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        .header { border-bottom: 2px solid #DE6262; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 15px; font-weight: bold; color: #DE6262; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: {{ $isRtl ? 'right' : 'left' }}; }
        th { background: #f1f5f9; width: 32%; font-size: 10px; color: #334155; }
    </style>
</head>
<body>
    <div class="header">
        <strong>{{ $clinic->name }}</strong>
        <div class="title">{{ __('dental.specialty_sheets.type_' . $sheet->sheet_type, [], $activeLocale) }} — {{ $sheet->title }}</div>
        <div style="font-size:10px; color:#64748b;">
            {{ __('dental.receipt.patient', [], $activeLocale) }}: {{ $sheet->patient?->name }} |
            {{ __('dental.common.dr_prefix', [], $activeLocale) }} {{ $sheet->doctor?->user?->name ?: '-' }} |
            {{ $sheet->performed_at?->format('Y-m-d') }}
            @if($sheet->tooth_number) | #{{ $sheet->tooth_number }} @endif
        </div>
    </div>

    <table>
        @foreach(array_filter($sheet->data ?? [], fn ($v) => $v !== null && $v !== '') as $key => $val)
            @php
                $labelKey = 'dental.specialty_sheets.' . $key;
                $fieldLabel = \Illuminate\Support\Facades\Lang::has($labelKey)
                    ? __($labelKey, [], $activeLocale)
                    : ucwords(str_replace('_', ' ', (string) $key));
            @endphp
            <tr>
                <th>{{ $fieldLabel }}</th>
                <td>{{ is_array($val) ? implode(', ', $val) : $val }}</td>
            </tr>
        @endforeach
    </table>

    @if($sheet->notes)
        <div style="margin-top: 16px;">
            <strong>{{ __('dental.chart.notes', [], $activeLocale) }}:</strong>
            <div style="margin-top: 4px; white-space: pre-line;">{{ $sheet->notes }}</div>
        </div>
    @endif
</body>
</html>
