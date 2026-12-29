<!DOCTYPE html>
<html lang="{{ $dentalLocale ?? app()->getLocale() }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('dental.app_name')) — {{ $dentalClinic->name ?? 'MedCura Dental' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/dental.css', 'resources/js/dental/main.tsx'])
    @livewireStyles
</head>
<body class="bg-slate-50 text-slate-900 antialiased {{ ($isRtl ?? false) ? 'dental-font-ar' : 'dental-font-en' }}">
@php
    $navItems = [
        [
            'route' => 'dental.today',
            'active' => request()->routeIs('dental.today'),
            'label' => __('dental.nav.today'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6" />',
        ],
        [
            'route' => 'dental.patients.*',
            'href' => route('dental.patients.index'),
            'active' => request()->routeIs('dental.patients.*'),
            'label' => __('dental.nav.patients'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />',
        ],
        [
            'route' => 'dental.appointments.index',
            'active' => request()->routeIs('dental.appointments.*'),
            'label' => __('dental.nav.appointments'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />',
        ],
        [
            'route' => 'dental.chart.index',
            'active' => request()->routeIs('dental.chart.*'),
            'label' => __('dental.nav.chart'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.5 3.5c-2.2 0-3.5 1.8-3.5 4 0 2.1.7 3.7 1.1 5.4.4 1.8.6 5.6 2 5.6 1 0 1.4-2.8 2.1-3.9.4-.6 1.2-.6 1.6 0 .7 1.1 1.1 3.9 2.1 3.9 1.4 0 1.6-3.8 2-5.6.4-1.7 1.1-3.3 1.1-5.4 0-2.2-1.3-4-3.5-4-1.2 0-2 .6-2.5 1.1-.5-.5-1.3-1.1-2.5-1.1z" />',
        ],
        [
            'route' => 'dental.finance.index',
            'active' => request()->routeIs('dental.finance.*', 'dental.installments.*'),
            'label' => __('dental.nav.finance'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />',
        ],
    ];
    $nextLocale = ($dentalLocale ?? 'en') === 'ar' ? 'en' : 'ar';
@endphp

<div class="min-h-screen flex bg-slate-50">
    {{-- Desktop Minimalist 5-Item Sidebar --}}
    <aside class="dental-no-print hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 {{ ($isRtl ?? false) ? 'lg:right-0 border-l' : 'lg:left-0 border-r' }} bg-white border-slate-200 z-30">
        <div class="h-16 px-5 flex items-center gap-3 border-b border-slate-100">
            <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center shadow-sm shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.5 3.5c-2.2 0-3.5 1.8-3.5 4 0 2.1.7 3.7 1.1 5.4.4 1.8.6 5.6 2 5.6 1 0 1.4-2.8 2.1-3.9.4-.6 1.2-.6 1.6 0 .7 1.1 1.1 3.9 2.1 3.9 1.4 0 1.6-3.8 2-5.6.4-1.7 1.1-3.3 1.1-5.4 0-2.2-1.3-4-3.5-4-1.2 0-2 .6-2.5 1.1-.5-.5-1.3-1.1-2.5-1.1z" />
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold text-slate-900 truncate">{{ $dentalClinic->name ?? 'Dental Clinic' }}</p>
                <p class="text-[11px] text-slate-500 truncate">{{ __('dental.clinic_subtitle') }}</p>
            </div>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto dental-scrollbar">
            @foreach($navItems as $item)
                <a href="{{ $item['href'] ?? route($item['route']) }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $item['active'] ? 'bg-sky-50 text-sky-700 shadow-sm ring-1 ring-sky-100' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ $item['active'] ? 'text-sky-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        {!! $item['icon'] !!}
                    </svg>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="p-3 border-t border-slate-100">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-medium text-rose-600 hover:bg-rose-50 transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>{{ __('dental.nav.logout') }}</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0 {{ ($isRtl ?? false) ? 'lg:pr-64' : 'lg:pl-64' }}">
        <header class="dental-no-print sticky top-0 z-20 h-16 bg-white/90 backdrop-blur border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="min-w-0 flex items-center gap-3">
                <div class="lg:hidden w-8 h-8 rounded-lg bg-sky-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.5 3.5c-2.2 0-3.5 1.8-3.5 4 0 2.1.7 3.7 1.1 5.4.4 1.8.6 5.6 2 5.6 1 0 1.4-2.8 2.1-3.9.4-.6 1.2-.6 1.6 0 .7 1.1 1.1 3.9 2.1 3.9 1.4 0 1.6-3.8 2-5.6.4-1.7 1.1-3.3 1.1-5.4 0-2.2-1.3-4-3.5-4-1.2 0-2 .6-2.5 1.1-.5-.5-1.3-1.1-2.5-1.1z" />
                    </svg>
                </div>
                <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">@yield('header', __('dental.app_name'))</h1>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <form method="POST" action="{{ route('dental.locale') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $nextLocale }}">
                    <button type="submit"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
                        {{ $nextLocale === 'ar' ? 'العربية' : 'EN' }}
                    </button>
                </form>

                <div class="hidden sm:flex items-center gap-2 ps-2 border-s border-slate-200">
                    <span class="w-7 h-7 rounded-full bg-sky-100 text-sky-700 text-xs font-bold flex items-center justify-center">
                        {{ mb_substr(Auth::user()->name ?? 'D', 0, 1) }}
                    </span>
                    <span class="text-xs font-medium text-slate-700 max-w-[140px] truncate">{{ Auth::user()->name ?? '' }}</span>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 pb-24 lg:pb-8 max-w-7xl w-full mx-auto">
            @if(session('dental_success'))
                <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium">
                    {{ session('dental_success') }}
                </div>
            @endif
            @if(session('dental_error'))
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-medium">
                    {{ session('dental_error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Mobile Bottom Navigation (5 core items) --}}
    <nav class="dental-no-print lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 z-30 grid grid-cols-5 h-16 shadow-lg">
        @foreach($navItems as $item)
            <a href="{{ $item['href'] ?? route($item['route']) }}"
               class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ $item['active'] ? 'text-sky-600' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    {!! $item['icon'] !!}
                </svg>
                <span class="truncate max-w-[64px]">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
</div>

@livewireScripts
@stack('scripts')
</body>
</html>
