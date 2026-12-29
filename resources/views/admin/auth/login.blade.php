<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login - MedCura AI</title>

    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="{{ asset('css/medcura-public.css') }}?v={{ filemtime(public_path('css/medcura-public.css')) }}">
</head>
<body class="gp-body">
    <div class="gp-page">
        <section class="gp-auth-page" style="min-height:100vh;display:flex;align-items:center;padding:32px 0;">
            <div class="gp-container">
                <div class="gp-auth-shell is-narrow">
                    <aside class="gp-auth-aside">
                        <div>
                            <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                                 alt="MedCura AI"
                                 class="gp-auth-aside-logo"
                                 width="104" height="64" decoding="async">
                            <h2>Administration <span class="gp-gradient-text">console.</span></h2>
                            <p>Restricted system access for MedCura AI platform administrators, user oversight, and compliance controls.</p>
                            <ul class="gp-trust-list">
                                <li><span class="ck">&#10003;</span> <span>Audit-friendly administrative actions</span></li>
                                <li><span class="ck">&#10003;</span> <span>Role-based platform controls</span></li>
                                <li><span class="ck">&#10003;</span> <span>Encrypted session management</span></li>
                            </ul>
                        </div>
                        <div class="gp-auth-aside-foot">
                            <a href="{{ url('/') }}" style="color:#94A3B8;"><i class="fas fa-arrow-left" style="margin-right:6px;"></i>Back to MedCura AI</a>
                        </div>
                    </aside>

                    <div class="gp-auth-card">
                        <div class="gp-auth-eyebrow">
                            <span class="dot" aria-hidden="true"></span>
                            Admin Panel
                        </div>
                        <h1 class="gp-auth-title">Admin sign in</h1>
                        <p class="gp-auth-subtitle">Authorized platform administrators only.</p>

                        @if ($errors->any())
                            <div class="gp-alert gp-alert-error" role="alert">
                                <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                                <div>
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.login.submit') }}">
                            @csrf

                            <div class="gp-form-group">
                                <label for="email" class="gp-label">Email address</label>
                                <div class="gp-input-wrap">
                                    <span class="gp-input-icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-10 6L2 7"/></svg>
                                    </span>
                                    <input id="email" type="email" class="gp-input has-icon @error('email') is-invalid @enderror"
                                           name="email" value="{{ old('email') }}" required autocomplete="email" autofocus
                                           placeholder="admin@medcura.ai">
                                </div>
                            </div>

                            <div class="gp-form-group">
                                <label for="password" class="gp-label">Password</label>
                                <div class="gp-input-wrap">
                                    <span class="gp-input-icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    </span>
                                    <input id="password" type="password" class="gp-input has-icon has-toggle @error('password') is-invalid @enderror"
                                           name="password" required autocomplete="current-password"
                                           placeholder="Enter your password">
                                    <button type="button" class="gp-password-toggle" aria-label="Show password" onclick="togglePw('password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div style="margin:14px 0 22px;">
                                <label class="gp-check" for="remember">
                                    <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                    <span>Remember me</span>
                                </label>
                            </div>

                            <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                                Sign in to Admin Panel
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </button>
                        </form>

                        <div class="gp-auth-footer-link">
                            <a href="{{ url('/') }}"><i class="fas fa-arrow-left" style="margin-right:6px;"></i>Back to Main Site</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <script>
        function togglePw(id) {
            var input = document.getElementById(id);
            var icon = input?.parentElement?.querySelector('i');
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (icon) icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
        }
    </script>
</body>
</html>
