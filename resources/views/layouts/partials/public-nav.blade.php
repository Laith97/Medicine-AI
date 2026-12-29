{{-- Shared dark sticky navigation for all public / logged-out pages --}}
@php
    $authUser = auth()->check() ? auth()->user() : null;
    $dashUrl = url('/');
    if ($authUser) {
        $role = $authUser->role ?? '';
        if ($role === 'admin') {
            $dashUrl = url('/admin/dashboard');
        } elseif ($role === 'hospital_admin') {
            $dashUrl = url('/hospital-admin/dashboard');
        } elseif ($role === 'doctor') {
            $dashUrl = url('/dashboard');
        } else {
            $dashUrl = route('doctors.index');
        }
    }
    $isHome = request()->is('/');
    $isDoctors = request()->routeIs('doctors.*') || request()->routeIs('appointments.create');
    $isAbout = request()->routeIs('about');
    $isContact = request()->routeIs('contact');
    $isLookup = request()->routeIs('appointments.guest.*') || request()->routeIs('reviews.guest.*');
@endphp

<header class="lp-nav" role="banner">
    <div class="gp-container lp-nav-inner">
        <a href="{{ url('/') }}" class="lp-brand" aria-label="MedCura AI Home">
            <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                 alt="MedCura AI"
                 class="lp-nav-logo"
                 width="76"
                 height="46"
                 decoding="async">
        </a>

        <nav aria-label="Primary navigation">
            <ul class="lp-nav-links">
                <li><a href="{{ url('/') }}" class="{{ $isHome ? 'is-active' : '' }}">Home</a></li>
                <li><a href="{{ route('doctors.index') }}" class="{{ $isDoctors ? 'is-active' : '' }}">Find a Doctor</a></li>
                <li><a href="{{ route('appointments.guest.lookup') }}" class="{{ $isLookup ? 'is-active' : '' }}">Manage Booking</a></li>
                <li><a href="{{ route('about') }}" class="{{ $isAbout ? 'is-active' : '' }}">About</a></li>
                <li><a href="{{ route('contact') }}" class="{{ $isContact ? 'is-active' : '' }}">Contact</a></li>
            </ul>
        </nav>

        <div class="lp-nav-actions">
            @auth
                <a href="{{ $dashUrl }}" class="lp-nav-signin">Dashboard</a>
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="lp-btn-rose" style="padding:10px 18px;">Sign out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="lp-nav-signin {{ request()->routeIs('login') ? 'text-white' : '' }}">Sign in</a>
                <a href="{{ route('contact') }}" class="lp-btn-rose">Book a Demo</a>
            @endauth

            <button type="button" class="lp-mobile-toggle" id="gpMobileToggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="gpMobileMenu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>
    </div>

    <div class="lp-mobile-menu" id="gpMobileMenu">
        <ul>
            <li><a href="{{ url('/') }}" class="lp-mobile-link {{ $isHome ? 'is-active' : '' }}">Home</a></li>
            <li><a href="{{ route('doctors.index') }}" class="lp-mobile-link {{ $isDoctors ? 'is-active' : '' }}">Find a Doctor</a></li>
            <li><a href="{{ route('appointments.guest.lookup') }}" class="lp-mobile-link {{ $isLookup ? 'is-active' : '' }}">Manage Booking</a></li>
            <li><a href="{{ route('about') }}" class="lp-mobile-link {{ $isAbout ? 'is-active' : '' }}">About</a></li>
            <li><a href="{{ route('contact') }}" class="lp-mobile-link {{ $isContact ? 'is-active' : '' }}">Contact</a></li>
            @guest
                <li><a href="{{ route('login') }}" class="lp-mobile-link">Sign in</a></li>
            @endguest
        </ul>
        <div class="lp-mobile-actions">
            @auth
                <a href="{{ $dashUrl }}" class="lp-btn-rose">Dashboard</a>
            @else
                <a href="{{ route('contact') }}" class="lp-btn-rose">Book a Demo</a>
                <a href="{{ route('register.doctor') }}" class="lp-btn-glass">Start Free</a>
            @endauth
        </div>
    </div>
</header>
