<!DOCTYPE html>
<html lang="{{ $dentalLocale ?? 'en' }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dental.activate.title') }}</title>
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

    <div class="w-12 h-12 mx-auto rounded-2xl bg-sky-600 text-white flex items-center justify-center shadow-sm">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.5 3.5c-2.2 0-3.5 1.8-3.5 4 0 2.1.7 3.7 1.1 5.4.4 1.8.6 5.6 2 5.6 1 0 1.4-2.8 2.1-3.9.4-.6 1.2-.6 1.6 0 .7 1.1 1.1 3.9 2.1 3.9 1.4 0 1.6-3.8 2-5.6.4-1.7 1.1-3.3 1.1-5.4 0-2.2-1.3-4-3.5-4-1.2 0-2 .6-2.5 1.1-.5-.5-1.3-1.1-2.5-1.1z" />
        </svg>
    </div>

    <div class="space-y-2">
        <h1 class="text-xl font-bold text-slate-900">{{ __('dental.activate.title') }}</h1>
        <p class="text-sm text-slate-500">{{ __('dental.activate.subtitle') }}</p>
    </div>

    <form method="POST" action="{{ route('dental.activate.store') }}">
        @csrf
        <button type="submit" class="w-full py-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold shadow-sm transition">
            {{ __('dental.activate.button') }}
        </button>
    </form>
</div>
</body>
</html>
