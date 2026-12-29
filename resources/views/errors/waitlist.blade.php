<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Waitlist Error - MedCura AI</title>
    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/medcura-public.css') }}?v={{ filemtime(public_path('css/medcura-public.css')) }}">
</head>
<body class="gp-body">
    <div class="gp-page">
        <section class="gp-hero" style="min-height:100vh;display:flex;align-items:center;padding:40px 0;">
            <div class="gp-container-sm">
                <div class="gp-card gp-card-pad" style="text-align:center;">
                    <a href="{{ url('/') }}" style="display:inline-flex;justify-content:center;margin-bottom:20px;">
                        <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}" alt="MedCura AI" style="height:54px;width:auto;">
                    </a>
                    <div class="gp-feat-icon rose" style="margin:0 auto 16px;" aria-hidden="true">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h1 class="gp-auth-title" style="font-size:1.5rem;margin-bottom:10px;">Waitlist Request Could Not Be Completed</h1>
                    <p style="font-size:0.92rem;color:var(--lp-muted);line-height:1.6;margin-bottom:16px;">
                        {{ $message ?: 'An error occurred while processing your waitlist request.' }}
                    </p>

                    @if(!empty($errors) && is_array($errors))
                        <div class="gp-alert gp-alert-error" style="text-align:left;margin-bottom:18px;">
                            <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                            <ul>
                                @foreach($errors as $error)
                                    <li>{{ is_scalar($error) ? $error : json_encode($error) }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                        <a href="{{ url()->previous() }}" class="gp-btn gp-btn-rose">Go Back</a>
                        <a href="{{ url('/') }}" class="gp-btn gp-btn-outline">Return Home</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</body>
</html>
