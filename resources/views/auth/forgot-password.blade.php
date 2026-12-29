@extends('layouts.public')

@section('title', 'Forgot Password - MedCura AI')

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
                        <h2>Recover access <span class="gp-gradient-text">securely.</span></h2>
                        <p>Enter the email associated with your MedCura AI account and we'll send you a secure link to set a new password.</p>

                        <ul class="gp-trust-list">
                            <li><span class="ck">&#10003;</span> <span>Encrypted password reset tokens</span></li>
                            <li><span class="ck">&#10003;</span> <span>Works for doctors, staff &amp; patients</span></li>
                            <li><span class="ck">&#10003;</span> <span>No patient data is ever shared in reset emails</span></li>
                        </ul>
                    </div>

                    <div class="gp-auth-aside-foot">
                        Remembered your password? <a href="{{ route('login') }}" style="color:#FDA4AF;font-weight:600;">Back to sign in</a>
                    </div>
                </aside>

                <div class="gp-auth-card">
                    <div class="gp-auth-eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        Password Recovery
                    </div>
                    <h1 class="gp-auth-title">Reset your password</h1>
                    <p class="gp-auth-subtitle">We will email you a password reset link.</p>

                    @if (session('status'))
                        <div class="gp-alert gp-alert-success" role="status">
                            <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.email') }}">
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
                                       placeholder="Enter your email address">
                            </div>
                            @error('email')
                                <span class="gp-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                            Send reset link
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
