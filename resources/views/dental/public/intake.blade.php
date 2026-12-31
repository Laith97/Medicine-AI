@php
    $isAr = ($locale ?? app()->getLocale()) === 'ar';
    $loc = $isAr ? 'ar' : 'en';
@endphp
<!DOCTYPE html>
<html lang="{{ $loc }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dental.medical_intake.public_title', [], $loc) }} — {{ $clinic->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f8fafc; color: #0f172a; padding: 20px; }
        .wrap { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 26px; box-shadow: 0 10px 30px rgba(15,23,42,0.06); }
        .header { border-bottom: 2px solid #DE6262; padding-bottom: 14px; margin-bottom: 18px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header p { margin: 6px 0 0; color: #64748b; font-size: 13px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; }
        .box { border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; background: #f8fafc; }
        .box.risk { border-color: #fecdd3; background: #fff1f2; }
        .box h3 { margin: 0 0 10px; font-size: 13px; text-transform: uppercase; color: #334155; }
        .box.risk h3 { color: #9f1239; }
        label.chk { display: flex; align-items: center; gap: 8px; font-size: 13px; margin-bottom: 8px; cursor: pointer; }
        .field { margin-top: 14px; }
        .field label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; }
        input[type="text"], textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 11px; font-size: 14px; }
        textarea { min-height: 70px; }
        .btn { margin-top: 18px; width: 100%; background: #DE6262; color: #fff; border: 0; border-radius: 12px; padding: 12px 16px; font-size: 15px; font-weight: 700; cursor: pointer; }
        .alert { border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; font-size: 13px; font-weight: 600; }
        .alert-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .muted { color: #64748b; font-size: 12px; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="header">
            <h1>{{ $clinic->name }}</h1>
            <p>{{ __('dental.medical_intake.public_title', [], $loc) }} — {{ $patient->name }}</p>
        </div>

        @if(session('intake_success'))
            <div class="alert alert-ok">{{ __('dental.medical_intake.public_saved', [], $loc) }}</div>
        @endif

        @if($history->intake_submitted_at)
            <div class="muted">
                {{ __('dental.medical_intake.public_last_submitted', [], $loc) }}: {{ $history->intake_submitted_at->format('Y-m-d H:i') }}
            </div>
        @endif

        <form method="POST" action="{{ route('dental.intake.store', ['token' => $history->intake_token]) }}">
            @csrf

            <div class="grid" style="margin-top: 14px;">
                <div class="box risk">
                    <h3>{{ __('dental.medical_intake.high_risk', [], $loc) }}</h3>
                    @foreach($highRisk as $key)
                        <label class="chk">
                            <input type="checkbox" name="conditions[]" value="{{ $key }}" @checked(in_array($key, $activeFlags, true))>
                            <span>{{ __('dental.medical_intake.conditions.' . $key, [], $loc) }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="box">
                    <h3>{{ __('dental.medical_intake.general_conditions', [], $loc) }}</h3>
                    @foreach($moderate as $key)
                        <label class="chk">
                            <input type="checkbox" name="conditions[]" value="{{ $key }}" @checked(in_array($key, $activeFlags, true))>
                            <span>{{ __('dental.medical_intake.conditions.' . $key, [], $loc) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid" style="margin-top: 14px;">
                <div class="field">
                    <label>{{ __('dental.patients.allergies', [], $loc) }}</label>
                    <input type="text" name="allergies_text" value="{{ old('allergies_text', $history->allergies_text) }}">
                </div>
                <div class="field">
                    <label>{{ __('dental.patients.medications', [], $loc) }}</label>
                    <input type="text" name="current_medications" value="{{ old('current_medications', $history->current_medications) }}">
                </div>
                <div class="field">
                    <label>{{ __('dental.medical_intake.emergency_contact_name', [], $loc) }}</label>
                    <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $history->emergency_contact_name) }}">
                </div>
                <div class="field">
                    <label>{{ __('dental.medical_intake.emergency_contact_phone', [], $loc) }}</label>
                    <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $history->emergency_contact_phone) }}">
                </div>
                <div class="field">
                    <label>{{ __('dental.medical_intake.physician_name', [], $loc) }}</label>
                    <input type="text" name="physician_name" value="{{ old('physician_name', $history->physician_name) }}">
                </div>
            </div>

            <div class="field">
                <label>{{ __('dental.patients.notes', [], $loc) }}</label>
                <textarea name="notes">{{ old('notes', $history->notes) }}</textarea>
            </div>

            @if($errors->any())
                <div style="margin-top: 12px; color: #b91c1c; font-size: 13px;">
                    @foreach($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <button type="submit" class="btn">{{ __('dental.medical_intake.public_submit', [], $loc) }}</button>
        </form>
    </div>
</body>
</html>
