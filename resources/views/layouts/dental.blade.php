<!DOCTYPE html>
<html lang="{{ $dentalLocale ?? app()->getLocale() }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/medcura-ai-favicon.png') }}">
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
            'feature' => 'dashboard',
            'active' => request()->routeIs('dental.today'),
            'label' => __('dental.nav.today'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6" />',
        ],
        [
            'route' => 'dental.patients.*',
            'href' => route('dental.patients.index'),
            'feature' => 'patients',
            'active' => request()->routeIs('dental.patients.*'),
            'label' => __('dental.nav.patients'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />',
        ],
        [
            'route' => 'dental.appointments.index',
            'feature' => 'appointments',
            'active' => request()->routeIs('dental.appointments.*'),
            'label' => __('dental.nav.appointments'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />',
        ],
        [
            'route' => 'dental.chart.index',
            'feature' => 'clinical',
            'active' => request()->routeIs('dental.chart.*'),
            'label' => __('dental.nav.chart'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.5 3.5c-2.2 0-3.5 1.8-3.5 4 0 2.1.7 3.7 1.1 5.4.4 1.8.6 5.6 2 5.6 1 0 1.4-2.8 2.1-3.9.4-.6 1.2-.6 1.6 0 .7 1.1 1.1 3.9 2.1 3.9 1.4 0 1.6-3.8 2-5.6.4-1.7 1.1-3.3 1.1-5.4 0-2.2-1.3-4-3.5-4-1.2 0-2 .6-2.5 1.1-.5-.5-1.3-1.1-2.5-1.1z" />',
        ],
        [
            'route' => 'dental.finance.index',
            'feature' => 'finance',
            'active' => request()->routeIs('dental.finance.*', 'dental.installments.*'),
            'label' => __('dental.nav.finance'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />',
        ],
    ];

    $unreadNotifications = Auth::user()?->unreadNotifications()->count() ?? 0;

    $practiceNav = [
        [
            'route' => 'dental.availability.index',
            'feature' => 'schedule',
            'active' => request()->routeIs('dental.availability.*'),
            'label' => __('dental.nav.schedule'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
        ],
        [
            'route' => 'dental.notes.index',
            'feature' => 'clinical',
            'active' => request()->routeIs('dental.notes.*'),
            'label' => __('dental.nav.notes'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />',
        ],
        [
            'route' => 'dental.prescriptions.index',
            'feature' => 'clinical',
            'active' => request()->routeIs('dental.prescriptions.*', 'dental.diagnoses.*'),
            'label' => __('dental.nav.prescriptions'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />',
        ],
        [
            'route' => 'dental.messages.index',
            'feature' => 'messages',
            'active' => request()->routeIs('dental.messages.*'),
            'label' => __('dental.nav.messages'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />',
        ],
        [
            'route' => 'dental.recalls.index',
            'feature' => 'recalls',
            'active' => request()->routeIs('dental.recalls.*'),
            'label' => __('dental.nav.recalls'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />',
        ],
        [
            'route' => 'dental.operations.index',
            'feature' => 'operations',
            'active' => request()->routeIs('dental.operations.*'),
            'label' => __('dental.nav.operations'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />',
        ],
        [
            'route' => 'dental.analytics.index',
            'feature' => 'analytics',
            'active' => request()->routeIs('dental.analytics.*'),
            'label' => __('dental.nav.analytics'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />',
        ],
    ];

    $accountNav = [
        [
            'route' => 'dental.notifications.index',
            'feature' => 'notifications',
            'active' => request()->routeIs('dental.notifications.*'),
            'label' => __('dental.nav.notifications'),
            'badge' => $unreadNotifications > 0 ? $unreadNotifications : null,
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />',
        ],
        [
            'route' => 'dental.profile.edit',
            'feature' => 'profile',
            'active' => request()->routeIs('dental.profile.*'),
            'label' => __('dental.nav.profile'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />',
        ],
        [
            'route' => 'dental.staff.index',
            'feature' => 'staff',
            'active' => request()->routeIs('dental.staff.*'),
            'label' => __('dental.nav.staff'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />',
        ],
        [
            'route' => 'dental.procedures.index',
            'feature' => 'settings',
            'active' => request()->routeIs('dental.procedures.*'),
            'label' => __('dental.nav.settings'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />',
        ],
    ];

    $dentalCan = fn (string $feature): bool => Auth::check()
        && \App\Support\DentalPermissions::can(Auth::user(), $feature);

    $navItems = array_values(array_filter($navItems, fn (array $item): bool => $dentalCan($item['feature'] ?? 'dashboard')));
    $practiceNav = array_values(array_filter($practiceNav, fn (array $item): bool => $dentalCan($item['feature'] ?? 'dashboard')));
    $accountNav = array_values(array_filter($accountNav, fn (array $item): bool => $dentalCan($item['feature'] ?? 'dashboard')));

    $nextLocale = ($dentalLocale ?? 'en') === 'ar' ? 'en' : 'ar';
@endphp

<div class="min-h-screen flex bg-slate-50">
    {{-- Desktop Minimalist 5-Item Sidebar --}}
    <aside class="dental-no-print hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 {{ ($isRtl ?? false) ? 'lg:right-0 border-l' : 'lg:left-0 border-r' }} bg-white border-slate-200 z-30">
        <a href="{{ route('dental.today') }}" class="min-h-16 px-5 py-2 flex flex-col items-center justify-center gap-1 border-b border-slate-100">
            <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}" alt="MedCura AI" class="h-10 w-auto max-w-[160px] object-contain shrink-0">
            <p class="text-[11px] font-semibold text-slate-600 truncate max-w-full">{{ $dentalClinic->name ?? 'Dental Clinic' }}</p>
        </a>

        <nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto dental-scrollbar">
            @foreach($navItems as $item)
                <a href="{{ $item['href'] ?? route($item['route']) }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $item['active'] ? 'bg-primary-50 text-primary-700 shadow-sm ring-1 ring-primary-100' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ $item['active'] ? 'text-primary-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        {!! $item['icon'] !!}
                    </svg>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            <p class="px-3.5 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('dental.nav.practice') }}</p>
            @foreach($practiceNav as $item)
                <a href="{{ $item['href'] ?? route($item['route']) }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $item['active'] ? 'bg-primary-50 text-primary-700 shadow-sm ring-1 ring-primary-100' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ $item['active'] ? 'text-primary-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        {!! $item['icon'] !!}
                    </svg>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            <p class="px-3.5 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('dental.nav.account') }}</p>
            @foreach($accountNav as $item)
                <a href="{{ $item['href'] ?? route($item['route']) }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $item['active'] ? 'bg-primary-50 text-primary-700 shadow-sm ring-1 ring-primary-100' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 shrink-0 {{ $item['active'] ? 'text-primary-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        {!! $item['icon'] !!}
                    </svg>
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if(! empty($item['badge']))
                        <span class="px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold">{{ $item['badge'] }}</span>
                    @endif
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
                <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}" alt="MedCura AI" class="lg:hidden h-8 w-auto max-w-[110px] object-contain shrink-0">
                <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">@yield('header', __('dental.app_name'))</h1>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('dental.notifications.index') }}" aria-label="{{ __('dental.nav.notifications') }}"
                   class="relative p-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @if($unreadNotifications > 0)
                        <span class="absolute -top-1 -end-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[9px] font-bold flex items-center justify-center">{{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}</span>
                    @endif
                </a>

                <form method="POST" action="{{ route('dental.locale') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $nextLocale }}">
                    <button type="submit"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
                        {{ $nextLocale === 'ar' ? 'العربية' : 'EN' }}
                    </button>
                </form>

                <div class="hidden sm:flex items-center gap-2 ps-2 border-s border-slate-200">
                    <span class="w-7 h-7 rounded-full bg-primary-100 text-primary-700 text-xs font-bold flex items-center justify-center">
                        {{ mb_substr(Auth::user()->name ?? 'D', 0, 1) }}
                    </span>
                    <span class="text-xs font-medium text-slate-700 max-w-[140px] truncate">{{ Auth::user()->name ?? '' }}</span>
                </div>

                <details class="relative lg:hidden">
                    <summary class="list-none cursor-pointer px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                        {{ __('dental.nav.more') }}
                    </summary>
                    <div class="absolute end-0 mt-2 w-56 rounded-xl bg-white border border-slate-200 shadow-lg p-2 z-50 space-y-0.5">
                        @foreach(array_merge($practiceNav, $accountNav) as $item)
                            <a href="{{ $item['href'] ?? route($item['route']) }}"
                               class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium {{ $item['active'] ? 'bg-primary-50 text-primary-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                <svg class="w-4 h-4 shrink-0 {{ $item['active'] ? 'text-primary-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    {!! $item['icon'] !!}
                                </svg>
                                <span class="flex-1">{{ $item['label'] }}</span>
                                @if(! empty($item['badge']))
                                    <span class="px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </details>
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
    <nav class="dental-no-print lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 z-30 flex items-stretch justify-around h-16 shadow-lg">
        @foreach($navItems as $item)
            <a href="{{ $item['href'] ?? route($item['route']) }}"
               class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ $item['active'] ? 'text-primary-600' : 'text-slate-500' }}">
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
