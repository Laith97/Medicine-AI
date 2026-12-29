<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.microsoft-clarity')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'MedCura AI - Modern Clinical Workspace')</title>
    <meta name="description" content="@yield('meta_description', 'MedCura AI is a secure, HIPAA-conscious modern EMR for healthcare practices: smart scheduling, ambient voice transcription, digital prescriptions, telehealth, and billing.')">

    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/medcura-ai-favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    {{-- Icons used across public pages --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    {{-- Shared Public Design System --}}
    <link rel="stylesheet" href="{{ asset('css/medcura-public.css') }}?v={{ filemtime(public_path('css/medcura-public.css')) }}">

    @stack('styles')
</head>
<body class="gp-body @yield('body_class')">
    <a href="#main-content" class="sr-only" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">Skip to main content</a>

    @include('layouts.partials.public-nav')

    {{-- Flash messages --}}
    @if(session('success') || session('error') || session('warning') || session('info') || $errors->has('error'))
        <div class="gp-toast-wrap" id="gpToastWrap" aria-live="polite">
            @if(session('success'))
                <div class="gp-toast success" role="alert">
                    <i class="fas fa-check-circle" style="color:#10B981;margin-top:2px;"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="gp-toast-close" aria-label="Dismiss">&times;</button>
                </div>
            @endif
            @if(session('error') || $errors->has('error'))
                <div class="gp-toast error" role="alert">
                    <i class="fas fa-exclamation-circle" style="color:#EF4444;margin-top:2px;"></i>
                    <div>{{ session('error') ?? $errors->first('error') }}</div>
                    <button type="button" class="gp-toast-close" aria-label="Dismiss">&times;</button>
                </div>
            @endif
            @if(session('warning'))
                <div class="gp-toast warning" role="alert">
                    <i class="fas fa-exclamation-triangle" style="color:#F59E0B;margin-top:2px;"></i>
                    <div>{{ session('warning') }}</div>
                    <button type="button" class="gp-toast-close" aria-label="Dismiss">&times;</button>
                </div>
            @endif
            @if(session('info'))
                <div class="gp-toast info" role="status">
                    <i class="fas fa-info-circle" style="color:#0284C7;margin-top:2px;"></i>
                    <div>{{ session('info') }}</div>
                    <button type="button" class="gp-toast-close" aria-label="Dismiss">&times;</button>
                </div>
            @endif
        </div>
    @endif

    <main id="main-content">
        @yield('content')
    </main>

    @include('layouts.partials.public-footer')

    <script>
    (function () {
        'use strict';

        /* Mobile Navigation Drawer */
        var toggleBtn = document.getElementById('gpMobileToggle');
        var mobileMenu = document.getElementById('gpMobileMenu');
        if (toggleBtn && mobileMenu) {
            toggleBtn.addEventListener('click', function () {
                var open = mobileMenu.classList.toggle('is-open');
                toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            mobileMenu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    mobileMenu.classList.remove('is-open');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                });
            });
        }

        /* Toast dismiss + auto-dismiss */
        document.querySelectorAll('#gpToastWrap .gp-toast').forEach(function (toast) {
            var closeBtn = toast.querySelector('.gp-toast-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function () { toast.remove(); });
            }
            setTimeout(function () {
                if (toast && toast.parentNode) toast.remove();
            }, 7000);
        });

        /* Generic password toggle */
        window.gpTogglePassword = function (inputId, btn) {
            var input = document.getElementById(inputId);
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (btn) {
                var icon = btn.querySelector('i');
                if (icon) {
                    icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
                }
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            }
        };
    })();
    </script>

    @stack('scripts')
</body>
</html>
