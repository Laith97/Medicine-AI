@extends('layouts.public')

@section('title', 'Sign In - MedCura AI')

@section('content')
<div class="gp-page">
    <section class="gp-auth-page">
        <div class="gp-container">
            <div class="gp-auth-shell">
                {{-- Left: Dark Brand Showcase --}}
                <aside class="gp-auth-aside">
                    <div>
                        <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                             alt="MedCura AI"
                             class="gp-auth-aside-logo"
                             width="104"
                             height="64"
                             decoding="async">
                        <h2>Welcome back to <span class="gp-gradient-text">calmer care.</span></h2>
                        <p>Sign in to manage appointments, ambient clinical notes, digital prescriptions, and patient charts from one secure workspace.</p>

                        <ul class="gp-trust-list">
                            <li><span class="ck">&#10003;</span> <span>Ambient AI Scribe &amp; structured SOAP notes</span></li>
                            <li><span class="ck">&#10003;</span> <span>Smart scheduling with live availability</span></li>
                            <li><span class="ck">&#10003;</span> <span>Role-based clinical workspace for doctors &amp; patients</span></li>
                            <li><span class="ck">&#10003;</span> <span>Encrypted storage &amp; HIPAA-conscious design</span></li>
                        </ul>
                    </div>

                    <div class="gp-auth-aside-foot">
                        Trusted clinical infrastructure &middot; Role-based access &middot; 24/7 cloud access
                    </div>
                </aside>

                {{-- Right: Login Form --}}
                <div class="gp-auth-card">
                    <div class="gp-auth-eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        Secure Access
                    </div>
                    <h1 class="gp-auth-title">Sign in to your workspace</h1>
                    <p class="gp-auth-subtitle">Enter your credentials to access MedCura AI.</p>

                    @if (session('status'))
                        <div class="gp-alert gp-alert-success" role="status">
                            <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" novalidate>
                        @csrf

                        <div class="gp-form-group">
                            <label for="email" class="gp-label">Email address</label>
                            <div class="gp-input-wrap">
                                <span class="gp-input-icon" aria-hidden="true">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-10 6L2 7"/></svg>
                                </span>
                                <input id="email"
                                       type="email"
                                       name="email"
                                       class="gp-input has-icon @error('email') is-invalid @enderror"
                                       value="{{ old('email') }}"
                                       required
                                       autofocus
                                       autocomplete="username"
                                       placeholder="you@clinic.com">
                            </div>
                            @error('email')
                                <span class="gp-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="gp-form-group">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px;">
                                <label for="password" class="gp-label" style="margin-bottom:0;">Password</label>
                                @if(Route::has('password.request'))
                                    <a href="{{ route('password.request') }}" style="font-size:0.8rem;font-weight:600;color:var(--lp-rose-deep);">Forgot password?</a>
                                @endif
                            </div>
                            <div class="gp-input-wrap">
                                <span class="gp-input-icon" aria-hidden="true">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                </span>
                                <input id="password"
                                       type="password"
                                       name="password"
                                       class="gp-input has-icon has-toggle @error('password') is-invalid @enderror"
                                       required
                                       autocomplete="current-password"
                                       placeholder="Enter your password">
                                <button type="button"
                                        class="gp-password-toggle"
                                        aria-label="Show password"
                                        onclick="gpTogglePassword('password', this)">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('password')
                                <span class="gp-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin:16px 0 22px;">
                            <label class="gp-check" for="remember" style="margin:0;">
                                <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                <span>Remember me on this device</span>
                            </label>
                        </div>

                        <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                            Sign in
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </form>

                    <div class="gp-divider">New to MedCura AI?</div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <a href="{{ route('patient.register') }}" class="gp-btn gp-btn-outline gp-btn-block">
                            Create patient account
                        </a>
                        <a href="{{ route('register.doctor') }}" class="gp-btn gp-btn-dark gp-btn-block">
                            Join as a doctor
                        </a>
                    </div>

                    <div class="gp-auth-footer-link">
                        Need help accessing your account?
                        <a href="{{ route('contact') }}">Contact support</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
