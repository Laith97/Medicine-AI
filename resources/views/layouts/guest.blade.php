<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.microsoft-clarity')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'MedCura AI') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="{{ asset('css/medcura-public.css') }}?v={{ filemtime(public_path('css/medcura-public.css')) }}">
</head>
<body class="gp-body">
    <div class="gp-page">
        <section class="gp-auth-page" style="min-height:100vh;display:flex;align-items:center;">
            <div class="gp-container">
                <div class="gp-card gp-card-pad" style="max-width:520px;margin-inline:auto;">
                    <div style="text-align:center;margin-bottom:22px;">
                        <a href="{{ url('/') }}" aria-label="MedCura AI Home" style="display:inline-flex;align-items:center;justify-content:center;background:#070B15;padding:10px 20px;border-radius:16px;margin-bottom:16px;">
                            <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                                 alt="MedCura AI"
                                 style="height:48px;width:auto;filter:brightness(1.18);"
                                 width="79" height="48" decoding="async">
                        </a>
                    </div>
                    {{ $slot }}
                </div>
            </div>
        </section>
    </div>
</body>
</html>
