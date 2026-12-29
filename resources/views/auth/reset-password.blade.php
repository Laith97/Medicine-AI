@extends('layouts.public')

@section('title', 'Set New Password - MedCura AI')

@section('content')
<div class="gp-page">
    <section class="gp-auth-page">
        <div class="gp-container">
            <div class="gp-auth-shell is-narrow">
                <aside class="gp-auth-aside">
                    <div>
                        <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                             alt="MedCura AI"
                             class="gp-auth-aside-logo"
                             width="104"
                             height="64"
                             decoding="async">
                        <h2>Choose a strong <span class="gp-gradient-text">new password.</span></h2>
                        <p>Use at least 8 characters with a mix of letters, numbers, and symbols to protect clinical records.</p>

                        <ul class="gp-trust-list">
                            <li><span class="ck">&#10003;</span> <span>One-time secure reset link</span></li>
                            <li><span class="ck">&#10003;</span> <span>Encrypted credential storage</span></li>
                            <li><span class="ck">&#10003;</span> <span>Audit-friendly account security</span></li>
                        </ul>
                    </div>

                    <div class="gp-auth-aside-foot">
                        Need assistance? <a href="{{ route('contact') }}" style="color:#FDA4AF;font-weight:600;">Contact support</a>
                    </div>
                </aside>

                <div class="gp-auth-card">
                    <div class="gp-auth-eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        Account Security
                    </div>
                    <h1 class="gp-auth-title">Set new password</h1>
                    <p class="gp-auth-subtitle">Create a new password for your MedCura AI account.</p>

                    <form method="POST" action="{{ route('password.store') }}">
                        @csrf

                        <input type="hidden" name="token" value="{{ $request->route('token') }}">

                        <div class="gp-form-group">
                            <label for="email" class="gp-label">Email address</label>
                            <input id="email"
                                   type="email"
                                   name="email"
                                   class="gp-input @error('email') is-invalid @enderror"
                                   value="{{ old('email', $request->email) }}"
                                   required
                                   readonly
                                   style="background:#F8FAFC;color:#64748B;">
                            @error('email')
                                <span class="gp-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="gp-form-group">
                            <label for="password" class="gp-label">New password</label>
                            <div class="gp-input-wrap">
                                <input id="password"
                                       type="password"
                                       name="password"
                                       class="gp-input has-toggle @error('password') is-invalid @enderror"
                                       required
                                       autofocus
                                       placeholder="Enter your new password">
                                <button type="button" class="gp-password-toggle" aria-label="Show password" onclick="gpTogglePassword('password', this)">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('password')
                                <span class="gp-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="gp-form-group">
                            <label for="password_confirmation" class="gp-label">Confirm new password</label>
                            <div class="gp-input-wrap">
                                <input id="password_confirmation"
                                       type="password"
                                       name="password_confirmation"
                                       class="gp-input has-toggle"
                                       required
                                       placeholder="Confirm your new password">
                                <button type="button" class="gp-password-toggle" aria-label="Show password" onclick="gpTogglePassword('password_confirmation', this)">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                            Reset password
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </form>

                    <div class="gp-auth-footer-link">
                        <a href="{{ route('login') }}">&larr; Back to sign in</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
