<!DOCTYPE html>
<html lang="{{ $dentalLocale ?? 'en' }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dental.lab_portal.title') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/dental.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 p-4 sm:p-8 {{ ($isRtl ?? false) ? 'dental-font-ar' : 'dental-font-en' }}">
@php
    $steps = ['sent', 'received', 'in_progress', 'ready'];
    $currentIdx = array_search($order->status, $steps, true);
    $nextLocale = ($dentalLocale ?? 'en') === 'ar' ? 'en' : 'ar';
@endphp
<div class="max-w-lg mx-auto space-y-5">
    <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}" alt="MedCura AI" class="h-10 w-auto object-contain">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('dental.lab_portal.title') }}</h1>
            <p class="text-xs text-slate-500">{{ __('dental.lab_portal.subtitle') }}</p>
        </div>
        <form method="POST" action="{{ route('dental.locale') }}">
            @csrf
            <input type="hidden" name="locale" value="{{ $nextLocale }}">
            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold">
                {{ $nextLocale === 'ar' ? 'العربية' : 'EN' }}
            </button>
        </form>
    </div>

    @if(session('lab_updated'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-800">
            {{ session('lab_updated') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <span class="text-xs font-semibold text-slate-500">{{ __('dental.lab_portal.current_status') }}</span>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">
                {{ __('dental.lab_statuses.' . $order->status) }}
            </span>
        </div>

        {{-- Visual 4-Step Progress --}}
        <div class="grid grid-cols-4 gap-2">
            @foreach($steps as $i => $step)
                <div class="text-center space-y-1">
                    <div class="h-2 rounded-full {{ $i <= $currentIdx ? 'bg-indigo-600' : 'bg-slate-200' }}"></div>
                    <span class="block text-[10px] font-semibold {{ $i <= $currentIdx ? 'text-indigo-700' : 'text-slate-400' }}">
                        {{ __('dental.lab_statuses.' . $step) }}
                    </span>
                </div>
            @endforeach
        </div>

        <dl class="grid grid-cols-2 gap-3 text-sm pt-2">
            <div class="bg-slate-50 rounded-xl p-3">
                <dt class="text-[11px] text-slate-500">{{ __('dental.lab_portal.clinic') }}</dt>
                <dd class="font-bold text-slate-900">{{ $order->hospital?->name }}</dd>
            </div>
            <div class="bg-slate-50 rounded-xl p-3">
                <dt class="text-[11px] text-slate-500">{{ __('dental.lab_portal.doctor') }}</dt>
                <dd class="font-bold text-slate-900">{{ $order->doctor?->user?->name ? __('dental.common.dr_prefix') . ' ' . $order->doctor->user->name : '—' }}</dd>
            </div>
            <div class="bg-slate-50 rounded-xl p-3">
                <dt class="text-[11px] text-slate-500">{{ __('dental.lab_portal.patient') }}</dt>
                <dd class="font-bold text-slate-900">{{ $order->patient_display_name }}</dd>
            </div>
            <div class="bg-slate-50 rounded-xl p-3">
                <dt class="text-[11px] text-slate-500">{{ __('dental.lab_portal.tooth') }}</dt>
                <dd class="font-bold text-primary-700">{{ $order->tooth_number ? '#' . $order->tooth_number : '—' }}</dd>
            </div>
            <div class="bg-slate-50 rounded-xl p-3">
                <dt class="text-[11px] text-slate-500">{{ __('dental.lab_portal.material') }}</dt>
                <dd class="font-bold text-slate-900">{{ $order->material }}</dd>
            </div>
            <div class="bg-slate-50 rounded-xl p-3">
                <dt class="text-[11px] text-slate-500">{{ __('dental.lab_portal.shade') }}</dt>
                <dd class="font-bold text-indigo-700">{{ $order->shade ?: '—' }}</dd>
            </div>
        </dl>

        @if($order->due_date)
            <div class="text-xs text-slate-500">
                <strong>{{ __('dental.lab_portal.due_date') }}:</strong> {{ $order->due_date->format('Y-m-d') }}
            </div>
        @endif
        @if($order->notes)
            <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                <strong>{{ __('dental.lab_portal.notes') }}:</strong> {{ $order->notes }}
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <p class="text-xs font-bold text-slate-700">{{ __('dental.lab_portal.update_prompt') }}</p>
        <div class="grid grid-cols-1 gap-2.5">
            <form method="POST" action="{{ route('dental.lab-track.update', ['public_token' => $order->public_token]) }}">
                @csrf
                <input type="hidden" name="status" value="received">
                <button type="submit" class="w-full py-3 rounded-xl font-bold text-sm transition {{ $order->status === 'received' ? 'bg-indigo-600 text-white shadow' : 'bg-indigo-50 text-indigo-800 hover:bg-indigo-100 border border-indigo-200' }}">
                    {{ __('dental.lab_portal.btn_received') }}
                </button>
            </form>
            <form method="POST" action="{{ route('dental.lab-track.update', ['public_token' => $order->public_token]) }}">
                @csrf
                <input type="hidden" name="status" value="in_progress">
                <button type="submit" class="w-full py-3 rounded-xl font-bold text-sm transition {{ $order->status === 'in_progress' ? 'bg-primary-600 text-white shadow' : 'bg-primary-50 text-primary-800 hover:bg-primary-100 border border-primary-200' }}">
                    {{ __('dental.lab_portal.btn_in_progress') }}
                </button>
            </form>
            <form method="POST" action="{{ route('dental.lab-track.update', ['public_token' => $order->public_token]) }}">
                @csrf
                <input type="hidden" name="status" value="ready">
                <button type="submit" class="w-full py-3 rounded-xl font-bold text-sm transition {{ $order->status === 'ready' ? 'bg-emerald-600 text-white shadow' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 border border-emerald-200' }}">
                    {{ __('dental.lab_portal.btn_ready') }}
                </button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
