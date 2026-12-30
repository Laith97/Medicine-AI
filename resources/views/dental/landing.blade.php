<!DOCTYPE html>
<html lang="en" dir="ltr" class="dental-landing-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MedCura Dental — Your entire dental clinic, on one screen, powered by your voice</title>
    <meta name="description" content="MedCura Dental is the all-in-one workspace for dental clinics: patients, appointments, interactive dental chart, hands-free voice-to-chart AI, payments, installments and lab tracking. Start a 7-day free trial — no card required.">
    <link rel="canonical" href="{{ url('/dental-clinic') }}">
    <meta property="og:title" content="MedCura Dental — Your entire clinic, on one screen, powered by your voice">
    <meta property="og:description" content="Patients, appointments, interactive dental chart, voice AI, payments and lab tracking — no downloads, works on any device.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/dental-clinic') }}">
    <meta property="og:image" content="{{ asset('images/medcura-ai-logo-transparent.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Cairo:wght@500;600;700&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/css/dental-landing.css', 'resources/js/dental-landing/main.tsx'])
    <script>
        // Set lang/dir before first paint to avoid a flash when Arabic was chosen previously.
        (function () {
            var q = new URLSearchParams(window.location.search).get('lang');
            var l = q === 'ar' || q === 'en' ? q : null;
            if (!l) { try { l = window.localStorage.getItem('medcura-dental-landing-lang'); } catch (e) {} }
            if (l !== 'ar' && l !== 'en') { l = (window.navigator.language || '').toLowerCase().indexOf('ar') === 0 ? 'ar' : 'en'; }
            document.documentElement.lang = l;
            document.documentElement.dir = l === 'ar' ? 'rtl' : 'ltr';
        })();
    </script>
</head>
<body class="dental-landing-body bg-white text-slate-900 antialiased">
    <div
        id="dental-landing-root"
        data-trial-url="{{ $trialUrl }}"
        data-login-url="{{ $loginUrl }}"
        data-whatsapp-url="{{ $whatsappUrl }}"
        data-contact-url="{{ $contactUrl }}"
        data-monthly-price="{{ $monthlyPrice }}"
        data-currency="{{ $currency }}"
        data-logo-url="{{ $logoUrl }}"
    >
        <noscript>
            <p style="padding:2rem;text-align:center;font-family:system-ui,sans-serif;">
                MedCura Dental — Your entire dental clinic, on one screen, powered by your voice.
                Please enable JavaScript to view this page, or contact us at info@medcuraai.com.
            </p>
        </noscript>
    </div>
</body>
</html>
