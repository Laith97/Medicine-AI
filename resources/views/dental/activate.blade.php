<!DOCTYPE html>
<html lang="{{ $dentalLocale ?? 'en' }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dental.activate.title') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/dental.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex items-center justify-center p-6 {{ ($isRtl ?? false) ? 'dental-font-ar' : 'dental-font-en' }}">
@php
    $nextLocale = ($dentalLocale ?? 'en') === 'ar' ? 'en' : 'ar';
@endphp
<div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 shadow-sm p-7 space-y-5 text-center">
    <div class="flex justify-end">
        <form method="POST" action="{{ route('dental.locale') }}">
            @csrf
            <input type="hidden" name="locale" value="{{ $nextLocale }}">
            <button type="submit" class="px-3 py-1 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700">
                {{ $nextLocale === 'ar' ? 'العربية' : 'EN' }}
            </button>
        </form>
    </div>

    <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}" alt="MedCura AI" class="h-14 w-auto mx-auto object-contain">

    <div class="space-y-2">
        <h1 class="text-xl font-bold text-slate-900">{{ __('dental.activate.title') }}</h1>
        <p class="text-sm text-slate-500">{{ __('dental.activate.subtitle') }}</p>
    </div>

    <form method="POST" action="{{ route('dental.activate.store') }}">
        @csrf
        <button type="submit" class="w-full py-3 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-sm transition">
            {{ __('dental.activate.button') }}
        </button>
    </form>
</div>
</body>
</html>
