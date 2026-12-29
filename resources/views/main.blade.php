@extends('master')

@section('landing_mode', true)

@section('title', 'MedCura AI - Modern EMR & Intelligent Clinical Workspace')

@push('styles')
{{-- Landing SEO & structured data --}}
<meta name="description" content="MedCura AI is a secure, HIPAA-conscious modern EMR for healthcare practices: smart scheduling, ambient voice transcription, AI clinical copilot, digital prescriptions, telehealth, and billing in one workspace.">
<link rel="canonical" href="{{ url('/') }}">
<meta property="og:title" content="MedCura AI - Every clinic has a story. Make yours about care.">
<meta property="og:description" content="Smart scheduling, ambient transcription, digital prescriptions, telehealth, and billing in one secure clinical workspace.">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url('/') }}">
<link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => 'MedCura AI',
    'applicationCategory' => 'HealthApplication',
    'operatingSystem' => 'Web',
    'image' => asset('images/medcura-ai-logo-transparent.png'),
    'description' => 'Modern healthcare EMR and AI clinical workspace for doctors and patients.',
    'offers' => [
        '@type' => 'Offer',
        'price' => '0',
        'priceCurrency' => 'USD',
        'description' => 'Free trial, no credit card required',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<style>
/* ==========================================================================
   MedCura AI — Landing Page Design System (Scoped under .lp-root)
   ========================================================================== */
:root {
    --lp-bg-dark: #070B15;
    --lp-bg-dark-2: #0B1224;
    --lp-surface-dark: #0D1528;
    --lp-surface-dark-2: #111C35;
    --lp-border-dark: rgba(255, 255, 255, 0.09);
    --lp-rose: #F43F5E;
    --lp-rose-bright: #FF6B81;
    --lp-rose-deep: #E11D48;
    --lp-pink-soft: #FDA4AF;
    --lp-cyan: #38BDF8;
    --lp-blue: #3B82F6;
    --lp-indigo: #6366F1;
    --lp-emerald: #34D399;
    --lp-ink: #0F172A;
    --lp-ink-2: #1E293B;
    --lp-muted: #64748B;
    --lp-muted-dark: #94A3B8;
    --lp-border-light: #E5E7EB;
    --lp-bg-soft: #F8FAFC;
    --lp-font-display: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    --lp-font-body: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

html { scroll-behavior: smooth; }
body.landing-page-body {
    margin: 0 !important;
    padding: 0 !important;
    background: var(--lp-bg-dark) !important;
    color: #FFFFFF !important;
    font-family: var(--lp-font-body) !important;
    font-size: 16px;
    line-height: 1.55;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    overflow-x: clip;
}

.lp-root,
.lp-root * {
    box-sizing: border-box;
}

.lp-root {
    font-family: var(--lp-font-body) !important;
    font-weight: 400;
    color: var(--lp-ink);
    width: 100%;
    overflow-x: clip;
    position: relative;
}

.lp-root h1,
.lp-root h2,
.lp-root h3,
.lp-root h4,
.lp-root h5,
.lp-root h6 {
    font-family: var(--lp-font-display) !important;
    font-weight: 800;
    margin: 0;
    letter-spacing: -0.025em;
}

.lp-root p { margin: 0; }
.lp-root a { text-decoration: none; }
.lp-root button { cursor: pointer; font-family: inherit; }
.lp-root img, .lp-root svg { display: block; }

.lp-container {
    width: 100%;
    max-width: 1160px;
    margin-inline: auto;
    padding-inline: 24px;
}

.lp-container-narrow {
    width: 100%;
    max-width: 920px;
    margin-inline: auto;
    padding-inline: 24px;
}

/* Focus ring */
.lp-root a:focus-visible,
.lp-root button:focus-visible {
    outline: 2px solid var(--lp-rose-bright);
    outline-offset: 3px;
    border-radius: 8px;
}

/* ==========================================================================
   Top Navigation (Dark)
   ========================================================================== */
.lp-nav {
    position: sticky;
    top: 0;
    z-index: 1000;
    background: rgba(7, 11, 21, 0.88);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
}

.lp-nav-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 70px;
    gap: 20px;
}

.lp-brand {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: #FFFFFF;
    font-family: var(--lp-font-display);
    font-weight: 800;
    font-size: 1.08rem;
    letter-spacing: -0.02em;
    flex-shrink: 0;
    transition: transform 0.2s ease, filter 0.2s ease;
}

.lp-brand:hover {
    color: #FFFFFF;
    transform: translateY(-1px);
}

.lp-nav-logo {
    height: 46px;
    width: auto;
    display: block;
    filter: brightness(1.18) drop-shadow(0 0 12px rgba(255, 255, 255, 0.12));
    transition: filter 0.2s ease;
}

.lp-brand:hover .lp-nav-logo {
    filter: brightness(1.26) drop-shadow(0 0 14px rgba(244, 63, 94, 0.3));
}

.lp-footer-logo {
    height: 58px;
    width: auto;
    display: block;
    margin-bottom: 12px;
}

.lp-nav-links {
    display: flex;
    align-items: center;
    gap: 28px;
    list-style: none;
    margin: 0;
    padding: 0;
}

.lp-nav-links a {
    font-size: 0.875rem;
    font-weight: 500;
    color: #94A3B8;
    transition: color 0.18s ease;
}

.lp-nav-links a:hover {
    color: #FFFFFF;
}

.lp-nav-actions {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-shrink: 0;
}

.lp-nav-signin {
    font-size: 0.875rem;
    font-weight: 500;
    color: #CBD5E1;
    padding: 8px 10px;
    transition: color 0.18s ease;
}

.lp-nav-signin:hover { color: #FFFFFF; }

.lp-btn-rose {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #FF627C 0%, #F43F5E 55%, #E11D48 100%);
    color: #FFFFFF !important;
    font-family: var(--lp-font-body);
    font-weight: 600;
    font-size: 0.875rem;
    line-height: 1.2;
    box-shadow: 0 6px 20px rgba(244, 63, 94, 0.35);
    transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
}

.lp-btn-rose:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 26px rgba(244, 63, 94, 0.5);
    filter: brightness(1.05);
    color: #FFFFFF !important;
}

.lp-btn-glass {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 11px 22px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.68);
    border: 1px solid rgba(255, 255, 255, 0.18);
    color: #F8FAFC !important;
    font-weight: 600;
    font-size: 0.92rem;
    transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
}

.lp-btn-glass:hover {
    background: rgba(30, 41, 59, 0.88);
    border-color: rgba(255, 255, 255, 0.34);
    color: #FFFFFF !important;
    transform: translateY(-1px);
}

.lp-btn-lg {
    padding: 13px 26px;
    font-size: 0.95rem;
}

.lp-mobile-toggle {
    display: none;
    width: 40px;
    height: 40px;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.06);
    color: #FFFFFF;
    padding: 0;
}

.lp-mobile-menu {
    display: none;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    background: #080D1B;
    padding: 14px 24px 20px;
}

.lp-mobile-menu.is-open { display: block; }

.lp-mobile-menu ul {
    list-style: none;
    margin: 0 0 14px;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.lp-mobile-menu a.lp-mobile-link {
    display: block;
    padding: 10px 12px;
    border-radius: 10px;
    color: #CBD5E1;
    font-weight: 500;
    font-size: 0.95rem;
}

.lp-mobile-menu a.lp-mobile-link:hover {
    background: rgba(255, 255, 255, 0.06);
    color: #FFFFFF;
}

.lp-mobile-actions {
    display: flex;
    gap: 10px;
    padding-top: 10px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.lp-mobile-actions a { flex: 1; }

/* ==========================================================================
   Hero Section (Dark Navy + Ambient Glows + Dot Grid)
   ========================================================================== */
.lp-hero {
    position: relative;
    padding: 56px 0 72px;
    background:
        radial-gradient(circle at 82% 14%, rgba(244, 63, 94, 0.26) 0%, transparent 44%),
        radial-gradient(circle at 14% 24%, rgba(56, 189, 248, 0.17) 0%, transparent 42%),
        radial-gradient(circle at 52% 78%, rgba(225, 29, 72, 0.16) 0%, transparent 46%),
        linear-gradient(180deg, #070B15 0%, #0C1225 52%, #070B15 100%);
    color: #FFFFFF;
    overflow: hidden;
}

.lp-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(148, 163, 184, 0.16) 1px, transparent 1px);
    background-size: 26px 26px;
    mask-image: radial-gradient(ellipse 75% 65% at 50% 42%, #000 35%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 75% 65% at 50% 42%, #000 35%, transparent 100%);
    pointer-events: none;
}

.lp-hero > .lp-container { position: relative; z-index: 2; }

.lp-hero-top {
    text-align: center;
    max-width: 820px;
    margin-inline: auto;
}

.lp-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 15px;
    border-radius: 999px;
    background: rgba(14, 116, 144, 0.22);
    border: 1px solid rgba(56, 189, 248, 0.34);
    color: #7DD3FC;
    font-size: 0.71rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
}

.lp-hero-badge-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #38BDF8;
    box-shadow: 0 0 10px #38BDF8;
}

.lp-hero h1 {
    margin-top: 20px;
    font-size: clamp(2.35rem, 5.4vw, 4rem);
    line-height: 1.08;
    letter-spacing: -0.032em;
    color: #FFFFFF;
}

.lp-gradient-text {
    background: linear-gradient(120deg, #FF8A9B 0%, #F43F5E 55%, #FB7185 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.lp-hero-sub {
    margin: 18px auto 0;
    max-width: 600px;
    color: #94A3B8;
    font-size: clamp(0.98rem, 1.4vw, 1.08rem);
    line-height: 1.65;
}

.lp-hero-ctas {
    margin-top: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    flex-wrap: wrap;
}

.lp-play-circle {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.14);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.lp-hero-trust {
    margin-top: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px 22px;
    font-size: 0.78rem;
    color: #94A3B8;
}

.lp-trust-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.lp-trust-check {
    color: #34D399;
    font-weight: 700;
    flex-shrink: 0;
}

/* ==========================================================================
   3D-Tilted Hero App Dashboard Mockup
   ========================================================================== */
.lp-hero-mockup-stage {
    position: relative;
    margin-top: 50px;
    perspective: 1800px;
}

.lp-hero-mockup-glow {
    position: absolute;
    inset: 8% 8% -4%;
    background:
        radial-gradient(circle at 25% 40%, rgba(56, 189, 248, 0.24), transparent 52%),
        radial-gradient(circle at 78% 60%, rgba(244, 63, 94, 0.26), transparent 52%);
    filter: blur(56px);
    pointer-events: none;
    z-index: 0;
}

.lp-hero-mockup-frame {
    position: relative;
    z-index: 1;
    max-width: 980px;
    margin-inline: auto;
    padding: 1px;
    border-radius: 18px;
    background: linear-gradient(135deg, rgba(56, 189, 248, 0.45), rgba(255, 255, 255, 0.12) 38%, rgba(244, 63, 94, 0.48));
    box-shadow:
        0 36px 90px rgba(0, 0, 0, 0.72),
        0 0 70px rgba(56, 189, 248, 0.12),
        0 0 80px rgba(244, 63, 94, 0.14);
    transform: rotateX(7deg) rotateY(-1.2deg);
    transform-style: preserve-3d;
    transition: transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
}

.lp-hero-mockup-frame:hover {
    transform: rotateX(2.5deg) rotateY(0deg) translateY(-4px);
}

.lp-hero-mockup {
    background: #090F1E;
    border-radius: 17px;
    overflow: hidden;
}

.lp-mock-topbar {
    height: 36px;
    padding: 0 14px;
    background: #0C1428;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.lp-mock-dots {
    display: flex;
    align-items: center;
    gap: 6px;
}

.lp-mock-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
}
.lp-mock-dot.r { background: #FF5F57; }
.lp-mock-dot.y { background: #FEBC2E; }
.lp-mock-dot.g { background: #28C840; }

.lp-mock-url {
    padding: 3px 14px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.07);
    color: #64748B;
    font-size: 0.68rem;
    font-weight: 500;
}

.lp-mock-live-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.68rem;
    font-weight: 600;
    color: #34D399;
}

.lp-mock-live-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #34D399;
    box-shadow: 0 0 8px rgba(52, 211, 153, 0.8);
}

.lp-hero-grid {
    display: grid;
    grid-template-columns: 152px 168px 1fr 182px;
    min-height: 412px;
    text-align: left;
}

/* Sidebar */
.lp-sidebar {
    background: #070C18;
    border-right: 1px solid rgba(255, 255, 255, 0.06);
    padding: 12px 8px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.lp-sidebar-brand {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4px 6px 8px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    margin-bottom: 8px;
}

.lp-sidebar-logo {
    height: 30px;
    width: auto;
    display: block;
    filter: brightness(1.18);
}

.lp-sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.lp-sidebar-item {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 6px 8px;
    border-radius: 7px;
    font-size: 0.71rem;
    font-weight: 500;
    color: #94A3B8;
}

.lp-sidebar-item.active {
    background: linear-gradient(135deg, #2563EB 0%, #38BDF8 100%);
    color: #FFFFFF;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
}

.lp-sidebar-item .lp-dot-ic {
    width: 12px;
    text-align: center;
    font-size: 0.68rem;
    opacity: 0.9;
}

.lp-sidebar-user {
    margin-top: 10px;
    padding: 8px;
    border-radius: 9px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.06);
    display: flex;
    align-items: center;
    gap: 8px;
}

.lp-avatar-xs {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: linear-gradient(135deg, #F43F5E, #FB7185);
    color: #FFFFFF;
    font-size: 0.64rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.lp-sidebar-user strong {
    display: block;
    font-size: 0.66rem;
    color: #F1F5F9;
    line-height: 1.2;
}
.lp-sidebar-user span {
    display: block;
    font-size: 0.58rem;
    color: #64748B;
}

/* Patient Queue */
.lp-queue-pane {
    background: #0A1022;
    border-right: 1px solid rgba(255, 255, 255, 0.06);
    padding: 12px 10px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.lp-pane-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.72rem;
    font-weight: 700;
    color: #E2E8F0;
    margin-bottom: 2px;
}

.lp-pane-count {
    font-size: 0.6rem;
    font-weight: 600;
    color: #38BDF8;
    background: rgba(56, 189, 248, 0.12);
    padding: 2px 6px;
    border-radius: 999px;
}

.lp-patient-card {
    padding: 8px 9px;
    border-radius: 9px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.05);
    display: flex;
    align-items: center;
    gap: 8px;
}

.lp-patient-card.active {
    background: rgba(56, 189, 248, 0.11);
    border-color: rgba(56, 189, 248, 0.38);
}

.lp-patient-av {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    font-size: 0.6rem;
    font-weight: 700;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.lp-av-blue { background: #3B82F6; }
.lp-av-rose { background: #F43F5E; }
.lp-av-teal { background: #0D9488; }
.lp-av-amber { background: #D97706; }

.lp-patient-meta strong {
    display: block;
    font-size: 0.68rem;
    font-weight: 600;
    color: #F1F5F9;
    line-height: 1.25;
}
.lp-patient-meta span {
    display: block;
    font-size: 0.58rem;
    color: #64748B;
}

/* Center Consultation Pane */
.lp-consult-pane {
    background: #0B1327;
    padding: 13px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 0;
}

.lp-consult-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.lp-consult-head strong {
    font-size: 0.76rem;
    font-weight: 700;
    color: #F8FAFC;
}

.lp-rec-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(244, 63, 94, 0.16);
    border: 1px solid rgba(244, 63, 94, 0.35);
    color: #FDA4AF;
    font-size: 0.6rem;
    font-weight: 600;
}

.lp-rec-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #F43F5E;
    animation: lpPulse 1.6s ease-in-out infinite;
}

.lp-wave-card {
    background: #101D3B;
    border: 1px solid rgba(56, 189, 248, 0.22);
    border-radius: 10px;
    padding: 10px 12px;
}

.lp-wave-bars {
    display: flex;
    align-items: center;
    gap: 3px;
    height: 28px;
}

.lp-wave-bar {
    flex: 1;
    border-radius: 99px;
    background: linear-gradient(180deg, #38BDF8 0%, #6366F1 100%);
    opacity: 0.85;
    animation: lpWave 1.9s ease-in-out infinite;
}

.lp-wave-meta {
    margin-top: 7px;
    display: flex;
    justify-content: space-between;
    font-size: 0.59rem;
    color: #7DD3FC;
}

.lp-dialogue-card {
    background: rgba(15, 25, 48, 0.85);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 10px;
    padding: 9px 10px;
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.lp-turn {
    font-size: 0.64rem;
    line-height: 1.42;
    color: #CBD5E1;
}

.lp-turn strong {
    color: #7DD3FC;
    font-weight: 600;
}
.lp-turn.patient strong { color: #FDA4AF; }

.lp-soap-card {
    background: rgba(15, 25, 48, 0.9);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 10px;
    padding: 10px 11px;
    display: flex;
    flex-direction: column;
    gap: 5px;
    flex: 1;
}

.lp-soap-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.59rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #7DD3FC;
    margin-bottom: 2px;
}

.lp-soap-row {
    font-size: 0.63rem;
    line-height: 1.4;
    color: #CBD5E1;
}

.lp-soap-row b {
    color: #F8FAFC;
    font-weight: 600;
}

/* Right Insights Pane */
.lp-insights-pane {
    background: #0A1022;
    border-left: 1px solid rgba(255, 255, 255, 0.06);
    padding: 12px 10px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.lp-insight-box {
    background: rgba(255, 255, 255, 0.035);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 9px;
    padding: 8px 9px;
}

.lp-insight-box-title {
    font-size: 0.61rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: #94A3B8;
    margin-bottom: 5px;
}

.lp-vitals-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 4px;
}

.lp-vital-chip {
    background: rgba(56, 189, 248, 0.1);
    border-radius: 6px;
    padding: 4px 3px;
    text-align: center;
}
.lp-vital-chip strong {
    display: block;
    font-size: 0.62rem;
    color: #E0F2FE;
    line-height: 1.2;
}
.lp-vital-chip span {
    display: block;
    font-size: 0.52rem;
    color: #64748B;
}

.lp-check-list {
    display: flex;
    flex-direction: column;
    gap: 5px;
    font-size: 0.63rem;
    color: #CBD5E1;
}

.lp-check-list div {
    display: flex;
    align-items: flex-start;
    gap: 5px;
    line-height: 1.35;
}

.lp-check-list .ck {
    color: #34D399;
    font-weight: 700;
    flex-shrink: 0;
}

.lp-mock-cta {
    margin-top: auto;
    display: block;
    width: 100%;
    text-align: center;
    padding: 8px 10px;
    border-radius: 8px;
    background: linear-gradient(135deg, #FF627C, #E11D48);
    color: #FFFFFF;
    font-size: 0.69rem;
    font-weight: 700;
    box-shadow: 0 6px 16px rgba(244, 63, 94, 0.35);
}

/* Hero 3-Column Stats Strip */
.lp-hero-stats {
    margin-top: 40px;
    max-width: 900px;
    margin-inline: auto;
    background: rgba(15, 23, 42, 0.72);
    border: 1px solid rgba(255, 255, 255, 0.09);
    border-radius: 16px;
    padding: 22px 16px;
    backdrop-filter: blur(12px);
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    text-align: center;
}

.lp-hero-stat {
    padding: 0 10px;
}
.lp-hero-stat + .lp-hero-stat {
    border-left: 1px solid rgba(255, 255, 255, 0.08);
}

.lp-hero-stat-num {
    font-family: var(--lp-font-display);
    font-size: clamp(1.4rem, 2.5vw, 1.95rem);
    font-weight: 800;
    color: #FFFFFF;
    letter-spacing: -0.02em;
    line-height: 1.15;
}

.lp-hero-stat-label {
    margin-top: 4px;
    font-size: 0.86rem;
    font-weight: 600;
    color: #E2E8F0;
}

.lp-hero-stat-sub {
    margin-top: 2px;
    font-size: 0.75rem;
    color: #64748B;
}

/* ==========================================================================
   Light Sections Shared
   ========================================================================== */
.lp-sec-light { background: #FFFFFF; color: var(--lp-ink); }
.lp-sec-soft { background: var(--lp-bg-soft); color: var(--lp-ink); }
.lp-sec-dark {
    position: relative;
    background:
        radial-gradient(circle at 85% 25%, rgba(56, 189, 248, 0.12), transparent 42%),
        radial-gradient(circle at 12% 80%, rgba(244, 63, 94, 0.14), transparent 42%),
        #070B15;
    color: #FFFFFF;
    overflow: hidden;
}

.lp-sec-pad { padding: 88px 0; }

.lp-sec-head {
    text-align: center;
    max-width: 640px;
    margin: 0 auto 44px;
}

.lp-sec-head h2 {
    font-size: clamp(1.85rem, 3.6vw, 2.65rem);
    line-height: 1.15;
    color: var(--lp-ink);
}

.lp-sec-dark .lp-sec-head h2 { color: #FFFFFF; }

.lp-sec-head p {
    margin-top: 12px;
    font-size: 1rem;
    color: var(--lp-muted);
    line-height: 1.6;
}

.lp-sec-dark .lp-sec-head p { color: #94A3B8; }

.lp-sec-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 13px;
    border-radius: 999px;
    margin-bottom: 14px;
    background: rgba(56, 189, 248, 0.12);
    border: 1px solid rgba(56, 189, 248, 0.25);
    color: #7DD3FC;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

/* ==========================================================================
   Section 2: Interactive Platform Stage
   ========================================================================== */
.lp-platform-grid {
    display: grid;
    grid-template-columns: 0.88fr 1.12fr;
    gap: 36px;
    align-items: center;
}

.lp-feature-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.lp-feature-card {
    width: 100%;
    text-align: left;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 18px 20px;
    border-radius: 16px;
    border: 1.5px solid var(--lp-border-light);
    background: #FFFFFF;
    position: relative;
    transition: border-color 0.22s ease, box-shadow 0.22s ease, background 0.22s ease, transform 0.22s ease;
}

.lp-feature-card:hover {
    border-color: #CBD5E1;
    transform: translateY(-1px);
}

.lp-feature-card.is-active {
    border-color: rgba(244, 63, 94, 0.72);
    background: linear-gradient(135deg, #FFF5F6 0%, #FFFFFF 78%);
    box-shadow: 0 12px 32px rgba(244, 63, 94, 0.14);
}

.lp-feat-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.lp-feat-icon.blue { background: #EFF6FF; color: #2563EB; }
.lp-feat-icon.rose { background: #FFE4E6; color: #E11D48; }
.lp-feat-icon.emerald { background: #ECFDF5; color: #059669; }
.lp-feat-icon.violet { background: #F5F3FF; color: #7C3AED; }

.lp-feat-body strong {
    display: block;
    font-family: var(--lp-font-display);
    font-size: 1rem;
    font-weight: 700;
    color: var(--lp-ink);
    line-height: 1.3;
}

.lp-feat-body span {
    display: block;
    margin-top: 4px;
    font-size: 0.85rem;
    color: var(--lp-muted);
    line-height: 1.45;
}

.lp-feat-dot {
    margin-left: auto;
    margin-top: 6px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #CBD5E1;
    flex-shrink: 0;
    transition: background 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
}

.lp-feature-card.is-active .lp-feat-dot {
    background: #F43F5E;
    box-shadow: 0 0 0 4px rgba(244, 63, 94, 0.2);
    transform: scale(1.1);
}

/* Live Dark Preview Window */
.lp-live-window {
    background: #0A1122;
    border-radius: 18px;
    border: 1px solid #1E293B;
    box-shadow: 0 26px 68px rgba(15, 23, 42, 0.22);
    overflow: hidden;
}

.lp-live-chrome {
    height: 38px;
    padding: 0 14px;
    background: #0D162C;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.lp-live-title {
    font-size: 0.72rem;
    font-weight: 600;
    color: #94A3B8;
}

.lp-live-badge {
    font-size: 0.65rem;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 999px;
    background: rgba(56, 189, 248, 0.14);
    color: #7DD3FC;
    border: 1px solid rgba(56, 189, 248, 0.25);
}

.lp-live-body {
    display: grid;
    grid-template-columns: 128px 1fr;
    min-height: 396px;
}

.lp-mini-sidebar {
    background: #070D1A;
    border-right: 1px solid rgba(255, 255, 255, 0.06);
    padding: 12px 8px;
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.lp-mini-nav-item {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 7px 8px;
    border-radius: 7px;
    font-size: 0.69rem;
    font-weight: 500;
    color: #64748B;
    transition: background 0.2s ease, color 0.2s ease;
}

.lp-mini-nav-item.is-active {
    background: rgba(37, 99, 235, 0.24);
    color: #E0F2FE;
    font-weight: 600;
}

.lp-live-stage {
    background: #0B1327;
    padding: 16px;
    position: relative;
}

.lp-scene-panel {
    display: none;
    flex-direction: column;
    gap: 11px;
    animation: lpFadeIn 0.28s ease;
}

.lp-scene-panel.is-active { display: flex; }

.lp-scene-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.lp-scene-head strong {
    font-family: var(--lp-font-display);
    font-size: 0.88rem;
    font-weight: 700;
    color: #F8FAFC;
}

.lp-chip {
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 0.61rem;
    font-weight: 600;
}
.lp-chip.rose { background: rgba(244, 63, 94, 0.18); color: #FDA4AF; border: 1px solid rgba(244, 63, 94, 0.35); }
.lp-chip.cyan { background: rgba(56, 189, 248, 0.16); color: #7DD3FC; border: 1px solid rgba(56, 189, 248, 0.3); }
.lp-chip.green { background: rgba(52, 211, 153, 0.16); color: #6EE7B7; border: 1px solid rgba(52, 211, 153, 0.3); }
.lp-chip.violet { background: rgba(139, 92, 246, 0.18); color: #C4B5FD; border: 1px solid rgba(139, 92, 246, 0.32); }

.lp-stage-card {
    background: rgba(15, 25, 48, 0.88);
    border: 1px solid rgba(255, 255, 255, 0.07);
    border-radius: 11px;
    padding: 11px 13px;
}

.lp-stage-footer {
    margin-top: auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding-top: 10px;
    border-top: 1px solid rgba(255, 255, 255, 0.07);
    font-size: 0.68rem;
    color: #94A3B8;
}

.lp-stage-btn {
    padding: 7px 13px;
    border-radius: 8px;
    border: none;
    background: linear-gradient(135deg, #FF627C, #E11D48);
    color: #FFFFFF;
    font-size: 0.69rem;
    font-weight: 700;
    white-space: nowrap;
}

/* Schedule Scene */
.lp-appt-list {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.lp-appt-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 9px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.06);
}

.lp-appt-row.highlight {
    background: rgba(56, 189, 248, 0.11);
    border-color: rgba(56, 189, 248, 0.34);
}

.lp-appt-left {
    display: flex;
    align-items: center;
    gap: 9px;
}

.lp-appt-time {
    font-size: 0.66rem;
    font-weight: 700;
    color: #7DD3FC;
    min-width: 46px;
}

.lp-appt-left strong {
    display: block;
    font-size: 0.72rem;
    color: #F1F5F9;
}
.lp-appt-left span {
    display: block;
    font-size: 0.6rem;
    color: #64748B;
}

/* Prescribe Scene */
.lp-rx-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 11px;
    border-radius: 9px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.06);
}

.lp-rx-row strong { display: block; font-size: 0.73rem; color: #F8FAFC; }
.lp-rx-row span { display: block; font-size: 0.6rem; color: #64748B; }

/* Billing Scene */
.lp-bill-kpis {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}

.lp-bill-kpi {
    background: rgba(255, 255, 255, 0.035);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 9px;
    padding: 9px 10px;
}
.lp-bill-kpi strong {
    display: block;
    font-family: var(--lp-font-display);
    font-size: 0.98rem;
    color: #FFFFFF;
}
.lp-bill-kpi span {
    display: block;
    font-size: 0.59rem;
    color: #64748B;
}

/* ==========================================================================
   Section 3: Intelligent Assistant at Work (Dark)
   ========================================================================== */
.lp-assistant-grid {
    display: grid;
    grid-template-columns: 0.84fr 1.16fr;
    gap: 44px;
    align-items: center;
}

.lp-steps-col {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding-left: 22px;
}

.lp-steps-col::before {
    content: '';
    position: absolute;
    left: 7px;
    top: 14px;
    bottom: 14px;
    width: 1.5px;
    background: linear-gradient(180deg, rgba(56, 189, 248, 0.55), rgba(244, 63, 94, 0.45), rgba(148, 163, 184, 0.15));
}

.lp-step-item {
    position: relative;
    width: 100%;
    text-align: left;
    background: transparent;
    border: 1px solid transparent;
    border-radius: 14px;
    padding: 14px 16px;
    color: #94A3B8;
    transition: background 0.22s ease, border-color 0.22s ease, color 0.22s ease;
}

.lp-step-item::before {
    content: '';
    position: absolute;
    left: -20px;
    top: 21px;
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: #0B1224;
    border: 2px solid #64748B;
    transition: background 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
}

.lp-step-item.is-active {
    background: rgba(15, 23, 42, 0.72);
    border-color: rgba(56, 189, 248, 0.28);
    color: #CBD5E1;
}

.lp-step-item.is-active::before {
    background: #38BDF8;
    border-color: #E0F2FE;
    box-shadow: 0 0 12px rgba(56, 189, 248, 0.85);
}

.lp-step-num {
    font-family: var(--lp-font-display);
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.12em;
    color: #7DD3FC;
    margin-bottom: 4px;
    display: block;
}

.lp-step-item h3 {
    font-size: 1.05rem;
    font-weight: 700;
    color: #FFFFFF;
    margin-bottom: 5px;
}

.lp-step-item p {
    font-size: 0.86rem;
    line-height: 1.55;
    color: #94A3B8;
}

/* Live Consultation Builder Card */
.lp-builder-card {
    background: linear-gradient(180deg, #0E172D 0%, #0A1122 100%);
    border: 1px solid rgba(56, 189, 248, 0.2);
    border-radius: 18px;
    padding: 18px;
    box-shadow: 0 30px 80px rgba(0, 0, 0, 0.55);
    display: flex;
    flex-direction: column;
    gap: 13px;
}

.lp-builder-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.lp-builder-head strong {
    font-family: var(--lp-font-display);
    font-size: 0.92rem;
    color: #F8FAFC;
}

.lp-builder-wave {
    background: rgba(15, 25, 50, 0.95);
    border: 1px solid rgba(56, 189, 248, 0.24);
    border-radius: 12px;
    padding: 12px 14px;
}

.lp-builder-checklist {
    background: rgba(15, 25, 50, 0.82);
    border: 1px solid rgba(255, 255, 255, 0.07);
    border-radius: 12px;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.lp-builder-check-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.76rem;
    color: #CBD5E1;
}

.lp-builder-check-row .ck-circle {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: rgba(52, 211, 153, 0.18);
    color: #34D399;
    font-size: 0.62rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.lp-builder-soap {
    background: rgba(15, 25, 50, 0.94);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 13px 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.lp-builder-soap-row {
    font-size: 0.76rem;
    line-height: 1.5;
    color: #CBD5E1;
}

.lp-builder-soap-row b {
    color: #7DD3FC;
    font-weight: 700;
}

.lp-builder-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-top: 4px;
    flex-wrap: wrap;
}

.lp-builder-foot span {
    font-size: 0.75rem;
    color: #94A3B8;
}

/* ==========================================================================
   Section 4: Metrics + Testimonials
   ========================================================================== */
.lp-metrics-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
    max-width: 940px;
    margin-inline: auto;
}

.lp-metric-card {
    background: #FFFFFF;
    border: 1px solid var(--lp-border-light);
    border-radius: 16px;
    padding: 22px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.03);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.lp-metric-card:hover {
    transform: translateY(-2px);
    border-color: #CBD5E1;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
}

.lp-metric-num {
    font-family: var(--lp-font-display);
    font-size: clamp(1.7rem, 2.7vw, 2.2rem);
    font-weight: 800;
    color: var(--lp-ink);
    letter-spacing: -0.03em;
    line-height: 1.1;
}

.lp-metric-title {
    margin-top: 4px;
    font-size: 0.92rem;
    font-weight: 600;
    color: var(--lp-ink-2);
}

.lp-metric-sub {
    margin-top: 2px;
    font-size: 0.78rem;
    color: var(--lp-muted);
}

.lp-sparkline {
    width: 112px;
    height: 50px;
    flex-shrink: 0;
}

/* Testimonials */
.lp-testimonials {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    max-width: 1040px;
    margin: 26px auto 0;
}

.lp-testi-card {
    background: #FFFFFF;
    border: 1px solid var(--lp-border-light);
    border-radius: 16px;
    padding: 20px 22px;
    display: flex;
    flex-direction: column;
    gap: 11px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
}

.lp-testi-head {
    display: flex;
    align-items: center;
    gap: 11px;
}

.lp-testi-av {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    color: #FFFFFF;
    font-family: var(--lp-font-display);
    font-weight: 700;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.lp-testi-head strong {
    display: block;
    font-family: var(--lp-font-display);
    font-size: 0.86rem;
    font-weight: 700;
    color: var(--lp-ink);
    line-height: 1.25;
}

.lp-testi-head span {
    display: block;
    font-size: 0.73rem;
    color: var(--lp-muted);
}

.lp-stars {
    color: #F59E0B;
    font-size: 0.88rem;
    letter-spacing: 2px;
    line-height: 1;
}

.lp-testi-quote {
    font-size: 0.85rem;
    line-height: 1.58;
    color: #475569;
}

/* ==========================================================================
   Section 5: Three Steps to Go Live
   ========================================================================== */
.lp-steps-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

.lp-go-live-card {
    background: #FFFFFF;
    border: 1px solid var(--lp-border-light);
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.lp-go-live-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 26px rgba(15, 23, 42, 0.07);
}

.lp-step-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    font-family: var(--lp-font-display);
    font-size: 0.8rem;
    font-weight: 800;
    margin-bottom: 14px;
}

.lp-step-pill.rose { background: #FFF1F2; color: #E11D48; }
.lp-step-pill.blue { background: #EFF6FF; color: #2563EB; }
.lp-step-pill.sky { background: #F0F9FF; color: #0284C7; }

.lp-go-live-card h3 {
    font-size: 1.02rem;
    font-weight: 700;
    color: var(--lp-ink);
    margin-bottom: 8px;
}

.lp-go-live-card p {
    font-size: 0.87rem;
    line-height: 1.58;
    color: var(--lp-muted);
}

/* ==========================================================================
   Section 6: FAQ Accordion
   ========================================================================== */
.lp-faq-list {
    max-width: 780px;
    margin-inline: auto;
    display: flex;
    flex-direction: column;
    gap: 11px;
}

.lp-faq-item {
    background: #FFFFFF;
    border: 1px solid var(--lp-border-light);
    border-radius: 13px;
    overflow: hidden;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.lp-faq-item.is-open {
    border-color: #CBD5E1;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
}

.lp-faq-trigger {
    width: 100%;
    background: transparent;
    border: none;
    padding: 17px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    text-align: left;
    font-family: var(--lp-font-display);
    font-size: 0.96rem;
    font-weight: 700;
    color: var(--lp-ink);
}

.lp-faq-chevron {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    color: #64748B;
    transition: transform 0.25s ease, color 0.25s ease;
}

.lp-faq-item.is-open .lp-faq-chevron {
    transform: rotate(180deg);
    color: var(--lp-rose);
}

.lp-faq-panel {
    display: grid;
    grid-template-rows: 0fr;
    transition: grid-template-rows 0.28s ease;
}

.lp-faq-item.is-open .lp-faq-panel {
    grid-template-rows: 1fr;
}

.lp-faq-panel-inner {
    overflow: hidden;
}

.lp-faq-panel-inner p {
    padding: 0 20px 18px;
    font-size: 0.9rem;
    line-height: 1.62;
    color: var(--lp-muted);
}

/* ==========================================================================
   Section 7: Final CTA Banner
   ========================================================================== */
.lp-final-cta-wrap {
    padding: 20px 0 90px;
    background: #FFFFFF;
}

.lp-final-cta {
    position: relative;
    border-radius: 24px;
    padding: 64px 28px;
    text-align: center;
    color: #FFFFFF;
    background:
        radial-gradient(circle at 16% 28%, rgba(56, 189, 248, 0.25) 0%, transparent 44%),
        radial-gradient(circle at 84% 72%, rgba(244, 63, 94, 0.28) 0%, transparent 46%),
        #080D1B;
    border: 1px solid rgba(255, 255, 255, 0.09);
    box-shadow: 0 28px 70px rgba(8, 13, 27, 0.28);
    overflow: hidden;
}

.lp-final-cta h2 {
    font-size: clamp(1.85rem, 3.8vw, 2.75rem);
    line-height: 1.15;
    color: #FFFFFF;
}

.lp-final-cta p {
    margin: 14px auto 0;
    max-width: 520px;
    color: #94A3B8;
    font-size: 1rem;
    line-height: 1.6;
}

.lp-final-ctas {
    margin-top: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    flex-wrap: wrap;
}

/* ==========================================================================
   Section 8: Clean Light Multi-Column Footer
   ========================================================================== */
.lp-footer {
    background: #FFFFFF;
    border-top: 1px solid var(--lp-border-light);
    padding: 54px 0 28px;
    color: var(--lp-ink);
}

.lp-footer-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr 1.15fr;
    gap: 26px;
    align-items: start;
}

.lp-footer-brand {
    display: inline-flex;
    align-items: center;
    margin-bottom: 8px;
    color: var(--lp-ink);
}

.lp-footer-tagline {
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--lp-ink-2);
    margin-bottom: 6px;
}

.lp-footer-desc {
    font-size: 0.79rem;
    color: var(--lp-muted);
    line-height: 1.55;
}

.lp-footer-col h4 {
    font-family: var(--lp-font-display);
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--lp-ink);
    margin-bottom: 12px;
    letter-spacing: 0.01em;
}

.lp-footer-col ul {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.lp-footer-col a {
    font-size: 0.79rem;
    color: var(--lp-muted);
    transition: color 0.16s ease;
}

.lp-footer-col a:hover {
    color: var(--lp-rose);
}

.lp-footer-trust {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.lp-trust-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.78rem;
    font-weight: 500;
    color: var(--lp-ink-2);
}

.lp-trust-icon {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #FFF1F2;
    color: #E11D48;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.65rem;
    font-weight: 800;
    flex-shrink: 0;
}

.lp-footer-bottom {
    margin-top: 36px;
    padding-top: 20px;
    border-top: 1px solid var(--lp-border-light);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    font-size: 0.78rem;
    color: var(--lp-muted);
}

.lp-footer-socials {
    display: flex;
    align-items: center;
    gap: 10px;
}

.lp-footer-socials a {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 1px solid var(--lp-border-light);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #64748B;
    transition: color 0.18s ease, border-color 0.18s ease, background 0.18s ease;
}

.lp-footer-socials a:hover {
    color: #FFFFFF;
    background: var(--lp-rose);
    border-color: var(--lp-rose);
}

/* ==========================================================================
   Animations & Reveal System (JS-gated, no-JS safe)
   ========================================================================== */
html.js .lp-reveal {
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.65s ease, transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
}
html.js .lp-reveal.is-in {
    opacity: 1;
    transform: none;
}

@keyframes lpWave {
    0%, 100% { transform: scaleY(0.35); }
    50% { transform: scaleY(1); }
}

@keyframes lpPulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.35; }
}

@keyframes lpFadeIn {
    from { opacity: 0; transform: translateY(5px); }
    to { opacity: 1; transform: none; }
}

/* ==========================================================================
   Responsive Breakpoints
   ========================================================================== */
@media (max-width: 1024px) {
    .lp-hero-grid {
        grid-template-columns: 132px 148px 1fr;
    }
    .lp-insights-pane { display: none; }
    .lp-platform-grid,
    .lp-assistant-grid {
        grid-template-columns: 1fr;
        gap: 28px;
    }
    .lp-footer-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }
}

@media (max-width: 860px) {
    .lp-nav-links,
    .lp-nav-signin,
    .lp-nav-actions .lp-btn-rose {
        display: none;
    }
    .lp-mobile-toggle { display: inline-flex; }
    .lp-hero-mockup-frame { transform: none; }
    .lp-hero-grid {
        grid-template-columns: 1fr;
        min-height: 0;
    }
    .lp-sidebar, .lp-queue-pane { display: none; }
    .lp-testimonials,
    .lp-steps-grid {
        grid-template-columns: 1fr;
    }
    .lp-metrics-grid {
        grid-template-columns: 1fr;
    }
    .lp-live-body {
        grid-template-columns: 1fr;
    }
    .lp-mini-sidebar { display: none; }
}

@media (max-width: 600px) {
    .lp-sec-pad { padding: 64px 0; }
    .lp-hero { padding: 40px 0 56px; }
    .lp-hero-stats {
        grid-template-columns: 1fr;
        gap: 14px;
    }
    .lp-hero-stat + .lp-hero-stat {
        border-left: none;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        padding-top: 14px;
    }
    .lp-footer-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .lp-footer-bottom {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (prefers-reduced-motion: reduce) {
    html { scroll-behavior: auto; }
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
    html.js .lp-reveal {
        opacity: 1 !important;
        transform: none !important;
    }
}
</style>
@endpush

@section('content')
{{-- ==================== LANDING PAGE ==================== --}}
<div class="lp-root" id="top">
    {{-- ==================== DARK TOP NAVIGATION ==================== --}}
    <header class="lp-nav" role="banner">
        <div class="lp-container lp-nav-inner">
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
                    <li><a href="#platform">Platform</a></li>
                    <li><a href="#ai-scribe">AI Scribe</a></li>
                    <li><a href="#how-it-works">Workflow</a></li>
                    <li><a href="{{ route('doctors.index') }}">For Patients</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </nav>

            <div class="lp-nav-actions">
                <a href="{{ route('login') }}" class="lp-nav-signin">Sign in</a>
                <a href="{{ route('contact') }}" class="lp-btn-rose">Book a Demo</a>
                <button type="button" class="lp-mobile-toggle" id="lpMobileToggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="lpMobileMenu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="lp-mobile-menu" id="lpMobileMenu">
            <ul>
                <li><a href="#platform" class="lp-mobile-link">Platform</a></li>
                <li><a href="#ai-scribe" class="lp-mobile-link">AI Scribe</a></li>
                <li><a href="#how-it-works" class="lp-mobile-link">Workflow</a></li>
                <li><a href="{{ route('doctors.index') }}" class="lp-mobile-link">For Patients</a></li>
                <li><a href="#faq" class="lp-mobile-link">FAQ</a></li>
                <li><a href="{{ route('login') }}" class="lp-mobile-link">Sign in</a></li>
            </ul>
            <div class="lp-mobile-actions">
                <a href="{{ route('contact') }}" class="lp-btn-rose">Book a Demo</a>
                <a href="{{ route('register.doctor') }}" class="lp-btn-glass">Start Free</a>
            </div>
        </div>
    </header>

    {{-- ==================== HERO SECTION ==================== --}}
    <section class="lp-hero" id="hero" aria-labelledby="lpHeroHeading">
        <div class="lp-container">
            <div class="lp-hero-top">
                <div class="lp-hero-badge">
                    <span class="lp-hero-badge-dot" aria-hidden="true"></span>
                    MedCura AI &mdash; Intelligent Medical Workspace
                </div>

                <h1 id="lpHeroHeading">
                    Every clinic has a story.<br>
                    Make yours about <span class="lp-gradient-text">care.</span>
                </h1>

                <p class="lp-hero-sub">
                    MedCura AI is the modern EMR that carries the paperwork &mdash; ambient transcription,
                    smart scheduling, digital prescriptions, telehealth, and billing &mdash; so your story stays focused on patients.
                </p>

                <div class="lp-hero-ctas">
                    <a href="{{ route('register.doctor') }}" class="lp-btn-rose lp-btn-lg">
                        Try MedCura AI Free
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </a>
                    <a href="#platform" class="lp-btn-glass lp-btn-lg">
                        <span class="lp-play-circle" aria-hidden="true">
                            <svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M7 5v14l11-7z"/>
                            </svg>
                        </span>
                        Explore Live Workspace
                    </a>
                </div>

                <div class="lp-hero-trust" aria-label="Platform security and reliability highlights">
                    <span class="lp-trust-item"><span class="lp-trust-check" aria-hidden="true">&#10003;</span> HIPAA-Conscious Design</span>
                    <span class="lp-trust-item"><span class="lp-trust-check" aria-hidden="true">&#10003;</span> Encrypted Storage &amp; Backups</span>
                    <span class="lp-trust-item"><span class="lp-trust-check" aria-hidden="true">&#10003;</span> Role-Based Access Control</span>
                    <span class="lp-trust-item"><span class="lp-trust-check" aria-hidden="true">&#10003;</span> 24/7 Cloud &amp; Mobile Access</span>
                </div>
            </div>

            {{-- 3D-Tilted Dashboard Preview --}}
            <div class="lp-hero-mockup-stage">
                <div class="lp-hero-mockup-glow" aria-hidden="true"></div>
                <div class="lp-hero-mockup-frame" role="img" aria-label="MedCura AI clinical workspace preview showing sidebar, today's patient queue, live ambient consultation transcription, SOAP note drafting, and AI clinical insights">
                    <div class="lp-hero-mockup">
                        <div class="lp-mock-topbar">
                            <div class="lp-mock-dots" aria-hidden="true">
                                <span class="lp-mock-dot r"></span>
                                <span class="lp-mock-dot y"></span>
                                <span class="lp-mock-dot g"></span>
                            </div>
                            <div class="lp-mock-url">app.medcura.ai/workspace</div>
                            <div class="lp-mock-live-pill">
                                <span class="lp-mock-live-dot" aria-hidden="true"></span>
                                Ambient AI Online
                            </div>
                        </div>

                        <div class="lp-hero-grid">
                            {{-- Sidebar --}}
                            <div class="lp-sidebar" aria-hidden="true">
                                <div>
                                    <div class="lp-sidebar-brand">
                                        <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                                             alt="MedCura AI"
                                             class="lp-sidebar-logo"
                                             width="49"
                                             height="30"
                                             decoding="async">
                                    </div>
                                    <div class="lp-sidebar-nav">
                                        <div class="lp-sidebar-item"><span class="lp-dot-ic">&#9633;</span> Dashboard</div>
                                        <div class="lp-sidebar-item active"><span class="lp-dot-ic">&#9679;</span> Patients</div>
                                        <div class="lp-sidebar-item"><span class="lp-dot-ic">&#9633;</span> Appointments</div>
                                        <div class="lp-sidebar-item"><span class="lp-dot-ic">&#9633;</span> AI Scribe</div>
                                        <div class="lp-sidebar-item"><span class="lp-dot-ic">&#9633;</span> Cases</div>
                                        <div class="lp-sidebar-item"><span class="lp-dot-ic">&#9633;</span> Prescriptions</div>
                                        <div class="lp-sidebar-item"><span class="lp-dot-ic">&#9633;</span> Billing</div>
                                        <div class="lp-sidebar-item"><span class="lp-dot-ic">&#9633;</span> Analytics</div>
                                    </div>
                                </div>
                                <div class="lp-sidebar-user">
                                    <span class="lp-avatar-xs">SC</span>
                                    <div>
                                        <strong>Dr. S. Carter</strong>
                                        <span>Family Medicine</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Patient Queue --}}
                            <div class="lp-queue-pane" aria-hidden="true">
                                <div class="lp-pane-title">
                                    <span>Today's Queue</span>
                                    <span class="lp-pane-count">4 visits</span>
                                </div>
                                <div class="lp-patient-card active">
                                    <span class="lp-patient-av lp-av-blue">EV</span>
                                    <div class="lp-patient-meta">
                                        <strong>Elena Vance</strong>
                                        <span>10:30 &middot; Follow-up</span>
                                    </div>
                                </div>
                                <div class="lp-patient-card">
                                    <span class="lp-patient-av lp-av-rose">MC</span>
                                    <div class="lp-patient-meta">
                                        <strong>Marcus Chen</strong>
                                        <span>11:00 &middot; New Patient</span>
                                    </div>
                                </div>
                                <div class="lp-patient-card">
                                    <span class="lp-patient-av lp-av-teal">PN</span>
                                    <div class="lp-patient-meta">
                                        <strong>Priya Nair</strong>
                                        <span>11:30 &middot; Telehealth</span>
                                    </div>
                                </div>
                                <div class="lp-patient-card">
                                    <span class="lp-patient-av lp-av-amber">JO</span>
                                    <div class="lp-patient-meta">
                                        <strong>James Okafor</strong>
                                        <span>12:00 &middot; Lab Review</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Main Consultation --}}
                            <div class="lp-consult-pane" aria-hidden="true">
                                <div class="lp-consult-head">
                                    <strong>Live Consultation &mdash; Elena Vance</strong>
                                    <span class="lp-rec-pill"><span class="lp-rec-dot"></span>Recording</span>
                                </div>

                                <div class="lp-wave-card">
                                    <div class="lp-wave-bars">
                                        @php
                                            $waveHeights = [38, 72, 54, 88, 62, 95, 48, 78, 100, 60, 82, 44, 92, 68, 50, 86, 58, 94, 64, 76, 42, 84, 52, 70, 90, 56, 66, 48];
                                        @endphp
                                        @foreach($waveHeights as $i => $h)
                                            <span class="lp-wave-bar" style="height: {{ $h }}%; animation-delay: {{ number_format($i * 0.08, 2) }}s;"></span>
                                        @endforeach
                                    </div>
                                    <div class="lp-wave-meta">
                                        <span>Live ambient audio capture</span>
                                        <span>02:14 &middot; 2 speakers detected</span>
                                    </div>
                                </div>

                                <div class="lp-dialogue-card">
                                    <div class="lp-turn"><strong>Doctor:</strong> How have you been feeling since we updated your evening sleep routine?</div>
                                    <div class="lp-turn patient"><strong>Patient:</strong> Much better overall &mdash; just mild headaches when I spend long hours on screens.</div>
                                </div>

                                <div class="lp-soap-card">
                                    <div class="lp-soap-label">
                                        <span>SOAP Note Draft</span>
                                        <span>Auto-structured</span>
                                    </div>
                                    <div class="lp-soap-row"><b>S:</b> Improved sleep quality; mild evening tension headaches.</div>
                                    <div class="lp-soap-row"><b>O:</b> BP 118/76 &middot; HR 72 bpm &middot; Temp 36.8&deg;C &middot; Alert.</div>
                                    <div class="lp-soap-row"><b>A:</b> Tension-type headache, improving without red flags.</div>
                                    <div class="lp-soap-row"><b>P:</b> Hydration, screen breaks, follow-up in 2 weeks.</div>
                                </div>
                            </div>

                            {{-- AI Insights Pane --}}
                            <div class="lp-insights-pane" aria-hidden="true">
                                <div class="lp-pane-title">
                                    <span>Patient Details</span>
                                    <span style="font-size:0.6rem;color:#64748B;">34F</span>
                                </div>

                                <div class="lp-insight-box">
                                    <div class="lp-insight-box-title">Vitals</div>
                                    <div class="lp-vitals-grid">
                                        <div class="lp-vital-chip"><strong>118/76</strong><span>BP</span></div>
                                        <div class="lp-vital-chip"><strong>72</strong><span>bpm</span></div>
                                        <div class="lp-vital-chip"><strong>36.8&deg;</strong><span>Temp</span></div>
                                    </div>
                                </div>

                                <div class="lp-insight-box">
                                    <div class="lp-insight-box-title">AI Clinical Insights</div>
                                    <div class="lp-check-list">
                                        <div><span class="ck">&#10003;</span> SOAP draft ready</div>
                                        <div><span class="ck">&#10003;</span> No drug interactions</div>
                                        <div><span class="ck">&#10003;</span> Digital Rx suggested</div>
                                    </div>
                                </div>

                                <div class="lp-insight-box">
                                    <div class="lp-insight-box-title">Active Rx</div>
                                    <div style="font-size:0.64rem;color:#CBD5E1;">Ibuprofen 400mg &middot; PRN headache</div>
                                    <div style="font-size:0.58rem;color:#64748B;margin-top:2px;">Allergy check: Penicillin</div>
                                </div>

                                <div class="lp-mock-cta">Save to Chart</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3-Column Hero Stats Bar --}}
            <div class="lp-hero-stats" aria-label="MedCura AI highlights">
                <div class="lp-hero-stat">
                    <div class="lp-hero-stat-num">2+ hrs</div>
                    <div class="lp-hero-stat-label">Saved per clinician weekly</div>
                    <div class="lp-hero-stat-sub">ambient transcription &amp; auto-charting</div>
                </div>
                <div class="lp-hero-stat">
                    <div class="lp-hero-stat-num">{{ number_format($stats['appointments'] ?? 0) }}+</div>
                    <div class="lp-hero-stat-label">Appointments managed</div>
                    <div class="lp-hero-stat-sub">video, phone &amp; in-clinic booking</div>
                </div>
                <div class="lp-hero-stat">
                    <div class="lp-hero-stat-num">{{ number_format($stats['doctors'] ?? 0) }}+</div>
                    <div class="lp-hero-stat-label">Active doctors</div>
                    <div class="lp-hero-stat-sub">practices running on MedCura AI</div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 2: ONE STAGE FOR THE WHOLE PRACTICE ==================== --}}
    <section class="lp-sec-light lp-sec-pad" id="platform" aria-labelledby="lpPlatformHeading">
        <div class="lp-container">
            <div class="lp-sec-head lp-reveal">
                <h2 id="lpPlatformHeading">One stage for the whole practice.</h2>
                <p>Select a scene &mdash; each lights up a part of the platform, live on the right.</p>
            </div>

            <div class="lp-platform-grid">
                {{-- Left Interactive Feature Cards --}}
                <div class="lp-feature-list" role="tablist" aria-label="Platform features">
                    <button type="button" class="lp-feature-card lp-reveal" role="tab" id="lpTab-schedule" aria-selected="false" aria-controls="lpPanel-schedule" data-lp-scene="schedule">
                        <span class="lp-feat-icon blue" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="3"/>
                                <path d="M16 2v4M8 2v4M3 10h18"/>
                                <path d="M9 15l2 2 4-4"/>
                            </svg>
                        </span>
                        <span class="lp-feat-body">
                            <strong>Smart Scheduling</strong>
                            <span>Online patient booking, automated reminders, and live calendar sync.</span>
                        </span>
                        <span class="lp-feat-dot" aria-hidden="true"></span>
                    </button>

                    <button type="button" class="lp-feature-card is-active lp-reveal" role="tab" id="lpTab-transcribe" aria-selected="true" aria-controls="lpPanel-transcribe" data-lp-scene="transcribe">
                        <span class="lp-feat-icon rose" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
                                <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                                <path d="M12 19v3"/>
                            </svg>
                        </span>
                        <span class="lp-feat-body">
                            <strong>Ambient Transcription</strong>
                            <span>Consultations charted as they happen with ambient clinical AI.</span>
                        </span>
                        <span class="lp-feat-dot" aria-hidden="true"></span>
                    </button>

                    <button type="button" class="lp-feature-card lp-reveal" role="tab" id="lpTab-prescribe" aria-selected="false" aria-controls="lpPanel-prescribe" data-lp-scene="prescribe">
                        <span class="lp-feat-icon emerald" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/>
                                <path d="M14 2v6h6"/>
                                <path d="M9 13h6M9 17h4"/>
                            </svg>
                        </span>
                        <span class="lp-feat-body">
                            <strong>Digital Prescriptions</strong>
                            <span>Interaction-checked, history-aware digital prescribing in seconds.</span>
                        </span>
                        <span class="lp-feat-dot" aria-hidden="true"></span>
                    </button>

                    <button type="button" class="lp-feature-card lp-reveal" role="tab" id="lpTab-bill" aria-selected="false" aria-controls="lpPanel-bill" data-lp-scene="bill">
                        <span class="lp-feat-icon violet" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <path d="M3 10h18M7 15h4"/>
                            </svg>
                        </span>
                        <span class="lp-feat-body">
                            <strong>Billing &amp; Invoicing</strong>
                            <span>One-click invoices, payment tracking, and full practice reporting.</span>
                        </span>
                        <span class="lp-feat-dot" aria-hidden="true"></span>
                    </button>
                </div>

                {{-- Right Live Dark Preview Window --}}
                <div class="lp-live-window lp-reveal">
                    <div class="lp-live-chrome">
                        <div class="lp-mock-dots" aria-hidden="true">
                            <span class="lp-mock-dot r"></span>
                            <span class="lp-mock-dot y"></span>
                            <span class="lp-mock-dot g"></span>
                        </div>
                        <span class="lp-live-title">MedCura AI &mdash; Live Workspace</span>
                        <span class="lp-live-badge" id="lpLiveBadge">Ambient Scribe</span>
                    </div>

                    <div class="lp-live-body">
                        <div class="lp-mini-sidebar" aria-hidden="true">
                            <div class="lp-mini-nav-item" data-lp-mini="schedule"><span>&#9633;</span> Schedule</div>
                            <div class="lp-mini-nav-item is-active" data-lp-mini="transcribe"><span>&#9679;</span> AI Scribe</div>
                            <div class="lp-mini-nav-item" data-lp-mini="prescribe"><span>&#9633;</span> Prescriptions</div>
                            <div class="lp-mini-nav-item" data-lp-mini="bill"><span>&#9633;</span> Billing</div>
                        </div>

                        <div class="lp-live-stage">
                            {{-- Scene 1: Schedule --}}
                            <div class="lp-scene-panel" id="lpPanel-schedule" role="tabpanel" aria-labelledby="lpTab-schedule" data-lp-panel="schedule">
                                <div class="lp-scene-head">
                                    <strong>Smart Scheduling &mdash; Today</strong>
                                    <span class="lp-chip cyan">Auto-reminders on</span>
                                </div>
                                <div class="lp-stage-card">
                                    <div class="lp-appt-list">
                                        <div class="lp-appt-row">
                                            <div class="lp-appt-left">
                                                <span class="lp-appt-time">09:00</span>
                                                <div><strong>Elena Vance</strong><span>Follow-up &middot; In-clinic</span></div>
                                            </div>
                                            <span class="lp-chip green">SMS Reminder sent</span>
                                        </div>
                                        <div class="lp-appt-row highlight">
                                            <div class="lp-appt-left">
                                                <span class="lp-appt-time">09:45</span>
                                                <div><strong>Marcus Chen</strong><span>Consultation &middot; Video Call</span></div>
                                            </div>
                                            <span class="lp-chip cyan">Calendar synced</span>
                                        </div>
                                        <div class="lp-appt-row">
                                            <div class="lp-appt-left">
                                                <span class="lp-appt-time">10:30</span>
                                                <div><strong>Priya Nair</strong><span>Lab Review &middot; Phone Call</span></div>
                                            </div>
                                            <span class="lp-chip green">Confirmed</span>
                                        </div>
                                        <div class="lp-appt-row">
                                            <div class="lp-appt-left">
                                                <span class="lp-appt-time">11:15</span>
                                                <div><strong>James Okafor</strong><span>Annual Checkup &middot; In-clinic</span></div>
                                            </div>
                                            <span class="lp-chip cyan">Slot open</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="lp-stage-footer">
                                    <span>&#10003; Online booking active &middot; 14 slots available this week</span>
                                    <span class="lp-stage-btn">New Booking</span>
                                </div>
                            </div>

                            {{-- Scene 2: Ambient Transcription (Default Active) --}}
                            <div class="lp-scene-panel is-active" id="lpPanel-transcribe" role="tabpanel" aria-labelledby="lpTab-transcribe" data-lp-panel="transcribe">
                                <div class="lp-scene-head">
                                    <strong>Live Consultation</strong>
                                    <span class="lp-chip rose">&#9679; Listening</span>
                                </div>
                                <div class="lp-stage-card">
                                    <div class="lp-wave-bars">
                                        @foreach([34, 68, 52, 86, 90, 60, 76, 44, 92, 68, 58, 84, 96, 54, 78, 48, 88, 64, 72, 50, 82, 62, 46, 74] as $i => $h)
                                            <span class="lp-wave-bar" style="height: {{ $h }}%; animation-delay: {{ number_format($i * 0.09, 2) }}s;"></span>
                                        @endforeach
                                    </div>
                                    <div class="lp-wave-meta" style="margin-top:8px;">
                                        <span>Audio stream &middot; Speaker separation active</span>
                                        <span>01:42</span>
                                    </div>
                                </div>

                                <div class="lp-stage-card lp-dialogue-card">
                                    <div class="lp-turn"><strong>Doctor:</strong> How have you been feeling since your last visit?</div>
                                    <div class="lp-turn patient"><strong>Patient:</strong> Much better, though I've had mild tension headaches in the evenings.</div>
                                </div>

                                <div class="lp-stage-card lp-soap-card">
                                    <div class="lp-soap-label">
                                        <span>Structured SOAP Note</span>
                                        <span>AI Draft</span>
                                    </div>
                                    <div class="lp-soap-row"><b>Subjective:</b> Improved baseline; mild evening headaches over 5 days.</div>
                                    <div class="lp-soap-row"><b>Objective:</b> BP 118/76, HR 72 bpm, Temp 36.8&deg;C, well-hydrated.</div>
                                    <div class="lp-soap-row"><b>Assessment:</b> Tension-type headache, stress-related.</div>
                                    <div class="lp-soap-row"><b>Plan:</b> Hydration, sleep routine, follow-up in 2 weeks.</div>
                                </div>

                                <div class="lp-stage-footer">
                                    <span>&#10003; Draft ready to map into EMR chart</span>
                                    <span class="lp-stage-btn">Save to Chart</span>
                                </div>
                            </div>

                            {{-- Scene 3: Digital Prescriptions --}}
                            <div class="lp-scene-panel" id="lpPanel-prescribe" role="tabpanel" aria-labelledby="lpTab-prescribe" data-lp-panel="prescribe">
                                <div class="lp-scene-head">
                                    <strong>Digital Prescriptions</strong>
                                    <span class="lp-chip green">Safety check passed</span>
                                </div>
                                <div class="lp-stage-card">
                                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.7rem;color:#94A3B8;margin-bottom:9px;">
                                        <span>Patient: <strong style="color:#F8FAFC;">Elena Vance &middot; 34F</strong></span>
                                        <span style="color:#FDA4AF;">Allergy: Penicillin</span>
                                    </div>
                                    <div class="lp-appt-list">
                                        <div class="lp-rx-row">
                                            <div><strong>Amlodipine 5 mg</strong><span>1 tablet daily &middot; 30-day supply</span></div>
                                            <span class="lp-chip green">Verified</span>
                                        </div>
                                        <div class="lp-rx-row">
                                            <div><strong>Ibuprofen 400 mg</strong><span>PRN mild tension headache &middot; Max 2/day</span></div>
                                            <span class="lp-chip cyan">No conflict</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="lp-stage-card" style="font-size:0.7rem;color:#CBD5E1;">
                                    <strong style="color:#6EE7B7;">&#10003; Interaction &amp; history check:</strong> No adverse interactions found against active diagnoses or allergy profile.
                                </div>
                                <div class="lp-stage-footer">
                                    <span>Rx #MC-4821 &middot; Ready for patient pickup</span>
                                    <span class="lp-stage-btn">E-Prescribe</span>
                                </div>
                            </div>

                            {{-- Scene 4: Billing & Invoicing --}}
                            <div class="lp-scene-panel" id="lpPanel-bill" role="tabpanel" aria-labelledby="lpTab-bill" data-lp-panel="bill">
                                <div class="lp-scene-head">
                                    <strong>Billing &amp; Invoicing</strong>
                                    <span class="lp-chip violet">Monthly Summary</span>
                                </div>
                                <div class="lp-bill-kpis">
                                    <div class="lp-bill-kpi"><strong>$4,280</strong><span>Collected</span></div>
                                    <div class="lp-bill-kpi"><strong>96%</strong><span>Paid on time</span></div>
                                    <div class="lp-bill-kpi"><strong>14</strong><span>Invoices</span></div>
                                </div>
                                <div class="lp-stage-card">
                                    <div class="lp-appt-list">
                                        <div class="lp-rx-row">
                                            <div><strong>INV-2041 &middot; Elena Vance</strong><span>Follow-up consultation</span></div>
                                            <strong style="color:#6EE7B7;font-size:0.74rem;">$120 Paid</strong>
                                        </div>
                                        <div class="lp-rx-row">
                                            <div><strong>INV-2042 &middot; Marcus Chen</strong><span>Video consultation</span></div>
                                            <strong style="color:#6EE7B7;font-size:0.74rem;">$85 Paid</strong>
                                        </div>
                                        <div class="lp-rx-row">
                                            <div><strong>INV-2043 &middot; Priya Nair</strong><span>Lab review &amp; care plan</span></div>
                                            <strong style="color:#7DD3FC;font-size:0.74rem;">$150 Processing</strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="lp-stage-footer">
                                    <span>&#10003; Automated invoices &amp; PDF receipts ready</span>
                                    <span class="lp-stage-btn">Export Report</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 3: INTELLIGENT ASSISTANT AT WORK ==================== --}}
    <section class="lp-sec-dark lp-sec-pad" id="ai-scribe" aria-labelledby="lpAssistantHeading">
        <div class="lp-container">
            <div class="lp-sec-head lp-reveal">
                <span class="lp-sec-eyebrow">Ambient Clinical AI</span>
                <h2 id="lpAssistantHeading">Our intelligent assistant at work.</h2>
                <p>How MedCura AI transforms natural consultations into structured clinical documentation.</p>
            </div>

            <div class="lp-assistant-grid">
                {{-- Left 3 Steps --}}
                <div class="lp-steps-col" role="tablist" aria-label="How MedCura AI works">
                    <button type="button" class="lp-step-item is-active lp-reveal" role="tab" aria-selected="true" data-lp-step="1">
                        <span class="lp-step-num">01</span>
                        <h3>Start consultation</h3>
                        <p>Ambient audio captures doctor&ndash;patient dialogue naturally across in-person, video, and phone encounters.</p>
                    </button>

                    <button type="button" class="lp-step-item lp-reveal" role="tab" aria-selected="false" data-lp-step="2">
                        <span class="lp-step-num">02</span>
                        <h3>Real-time processing</h3>
                        <p>AI transcribes, separates speakers, and drafts structured SOAP format (Subjective, Objective, Assessment, Plan) with clinical suggestions.</p>
                    </button>

                    <button type="button" class="lp-step-item lp-reveal" role="tab" aria-selected="false" data-lp-step="3">
                        <span class="lp-step-num">03</span>
                        <h3>Instant chart sync</h3>
                        <p>Notes, patient records, diagnoses, and digital prescriptions map cleanly into the patient chart and portal.</p>
                    </button>
                </div>

                {{-- Right Live Consultation Builder Mockup --}}
                <div class="lp-builder-card lp-reveal">
                    <div class="lp-builder-head">
                        <strong>Live Consultation Builder</strong>
                        <span class="lp-chip rose"><span class="lp-rec-dot" style="display:inline-block;margin-right:5px;"></span>Active</span>
                    </div>

                    <div class="lp-builder-wave">
                        <div style="display:flex;justify-content:space-between;font-size:0.65rem;color:#7DD3FC;margin-bottom:7px;">
                            <span>Live Consultation audio</span>
                            <span>Speaker diarization &middot; 2 voices</span>
                        </div>
                        <div class="lp-wave-bars">
                            @foreach([40, 74, 56, 88, 96, 62, 80, 46, 94, 66, 52, 86, 98, 58, 76, 48, 90, 68, 60, 82, 50, 72, 44, 84, 64, 92, 54, 70] as $i => $h)
                                <span class="lp-wave-bar" style="height: {{ $h }}%; animation-delay: {{ number_format($i * 0.07, 2) }}s;"></span>
                            @endforeach
                        </div>
                    </div>

                    <div class="lp-builder-checklist">
                        <div class="lp-builder-check-row"><span class="ck-circle">&#10003;</span> Speech-to-text transcript captured</div>
                        <div class="lp-builder-check-row"><span class="ck-circle">&#10003;</span> Speaker diarization applied (Doctor / Patient)</div>
                        <div class="lp-builder-check-row"><span class="ck-circle">&#10003;</span> Clinical entities extracted &amp; SOAP structured</div>
                        <div class="lp-builder-check-row"><span class="ck-circle">&#10003;</span> AI diagnosis support &amp; interaction safety checked</div>
                    </div>

                    <div class="lp-builder-soap">
                        <div class="lp-builder-soap-row"><b>Subjective:</b> Patient reports mild fatigue and occasional evening headaches over the past 5 days. No fever, chest pain, or shortness of breath.</div>
                        <div class="lp-builder-soap-row"><b>Objective:</b> BP 118/76 mmHg, HR 72 bpm, Temp 36.8&deg;C. Alert, well-hydrated, normal cardiopulmonary exam.</div>
                        <div class="lp-builder-soap-row"><b>Assessment:</b> Tension-type headache, likely stress-related. Copilot identified 2 similar resolved care plans.</div>
                        <div class="lp-builder-soap-row"><b>Plan:</b> Hydration, sleep hygiene, follow-up in 7 days. Digital prescription prepared for clinician sign-off.</div>
                    </div>

                    <div class="lp-builder-foot">
                        <span id="lpBuilderStatus">&#10003; Draft mapped to patient EMR chart</span>
                        <a href="{{ route('register.doctor') }}" class="lp-btn-rose" style="padding:8px 16px;font-size:0.8rem;">Sync to Patient Portal</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 4: NUMBERS & TESTIMONIALS ==================== --}}
    <section class="lp-sec-light lp-sec-pad" id="metrics" aria-labelledby="lpMetricsHeading">
        <div class="lp-container">
            <div class="lp-sec-head lp-reveal">
                <h2 id="lpMetricsHeading">Numbers that build the scene.</h2>
                <p>Proven clinical efficiency and calmer physician workdays.</p>
            </div>

            @php
                $liveRecords = max(((int) ($stats['doctors'] ?? 0)) + ((int) ($stats['appointments'] ?? 0)) + ((int) ($stats['patients'] ?? 0)), 1);
            @endphp

            <div class="lp-metrics-grid">
                {{-- Metric 1 --}}
                <div class="lp-metric-card lp-reveal">
                    <div>
                        <div class="lp-metric-num">27 min</div>
                        <div class="lp-metric-title">Saved per visit</div>
                        <div class="lp-metric-sub">ambient transcription &amp; SOAP drafting</div>
                    </div>
                    <svg class="lp-sparkline" viewBox="0 0 112 50" fill="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="lpSpark1" x1="0" y1="0" x2="0" y2="50" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#F43F5E" stop-opacity="0.28"/>
                                <stop offset="100%" stop-color="#F43F5E" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M2 40 C18 38, 26 28, 42 31 C58 34, 68 20, 82 18 C94 16, 102 8, 110 6 L110 48 L2 48 Z" fill="url(#lpSpark1)"/>
                        <path d="M2 40 C18 38, 26 28, 42 31 C58 34, 68 20, 82 18 C94 16, 102 8, 110 6" stroke="#F43F5E" stroke-width="2.4" stroke-linecap="round"/>
                    </svg>
                </div>

                {{-- Metric 2 --}}
                <div class="lp-metric-card lp-reveal">
                    <div>
                        <div class="lp-metric-num">40%+</div>
                        <div class="lp-metric-title">Less admin overhead</div>
                        <div class="lp-metric-sub">smart scheduling, reminders &amp; billing</div>
                    </div>
                    <svg class="lp-sparkline" viewBox="0 0 112 50" fill="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="lpSpark2" x1="0" y1="0" x2="0" y2="50" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#06B6D4" stop-opacity="0.28"/>
                                <stop offset="100%" stop-color="#06B6D4" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M2 41 C16 40, 26 34, 40 34 C54 34, 64 24, 78 18 C92 12, 102 7, 110 4 L110 48 L2 48 Z" fill="url(#lpSpark2)"/>
                        <path d="M2 41 C16 40, 26 34, 40 34 C54 34, 64 24, 78 18 C92 12, 102 7, 110 4" stroke="#06B6D4" stroke-width="2.4" stroke-linecap="round"/>
                    </svg>
                </div>

                {{-- Metric 3 --}}
                <div class="lp-metric-card lp-reveal">
                    <div>
                        <div class="lp-metric-num">98%</div>
                        <div class="lp-metric-title">Structured capture</div>
                        <div class="lp-metric-sub">clean clinical notes mapped to charts</div>
                    </div>
                    <svg class="lp-sparkline" viewBox="0 0 112 50" fill="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="lpSpark3" x1="0" y1="0" x2="0" y2="50" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#3B82F6" stop-opacity="0.28"/>
                                <stop offset="100%" stop-color="#3B82F6" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M2 42 C20 36, 30 30, 46 32 C62 34, 74 22, 88 18 C98 15, 104 10, 110 7 L110 48 L2 48 Z" fill="url(#lpSpark3)"/>
                        <path d="M2 42 C20 36, 30 30, 46 32 C62 34, 74 22, 88 18 C98 15, 104 10, 110 7" stroke="#3B82F6" stroke-width="2.4" stroke-linecap="round"/>
                    </svg>
                </div>

                {{-- Metric 4 (Live platform records) --}}
                <div class="lp-metric-card lp-reveal">
                    <div>
                        <div class="lp-metric-num">{{ number_format($liveRecords) }}+</div>
                        <div class="lp-metric-title">Live records tracked</div>
                        <div class="lp-metric-sub">doctors, bookings &amp; patient charts in platform</div>
                    </div>
                    <svg class="lp-sparkline" viewBox="0 0 112 50" fill="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="lpSpark4" x1="0" y1="0" x2="0" y2="50" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#FB7185" stop-opacity="0.3"/>
                                <stop offset="100%" stop-color="#FB7185" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M2 40 C18 42, 28 28, 44 26 C60 24, 72 18, 88 14 C98 11, 105 7, 110 5 L110 48 L2 48 Z" fill="url(#lpSpark4)"/>
                        <path d="M2 40 C18 42, 28 28, 44 26 C60 24, 72 18, 88 14 C98 11, 105 7, 110 5" stroke="#FB7185" stroke-width="2.4" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>

            {{-- Testimonials --}}
            @php
                $fallbackTestimonials = [
                    [
                        'name' => 'Dr. Sarah Mitchell, MD',
                        'specialty' => 'Family Medicine',
                        'initial' => 'S',
                        'bg' => 'linear-gradient(135deg, #3B82F6, #38BDF8)',
                        'quote' => '"MedCura AI completely changed my after-hours charting. Ambient transcription turns visits into clean SOAP notes before the patient even leaves the room."',
                    ],
                    [
                        'name' => 'Dr. Marcus Vance, DO',
                        'specialty' => 'Internal Medicine',
                        'initial' => 'M',
                        'bg' => 'linear-gradient(135deg, #F43F5E, #FB7185)',
                        'quote' => '"The AI copilot and smart prescriptions catch interaction risks early. Documentation is cleaner before the patient finishes checking out."',
                    ],
                    [
                        'name' => 'Dr. Elena Rostova, MD',
                        'specialty' => 'Pediatrics',
                        'initial' => 'E',
                        'bg' => 'linear-gradient(135deg, #0D9488, #34D399)',
                        'quote' => '"Scheduling, telehealth video calls, and billing finally live in one calm workspace. My practice runs noticeably smoother every single day."',
                    ],
                ];

                $testimonials = [];
                if (isset($featuredReviews) && $featuredReviews->count() > 0) {
                    foreach ($featuredReviews as $rev) {
                        $displayName = $rev->patient_display_name ?: 'Verified Patient';
                        $initial = strtoupper(substr(trim($displayName), 0, 1) ?: 'P');
                        $testimonials[] = [
                            'name' => $displayName,
                            'specialty' => 'Verified Patient Review &middot; ' . $rev->rating . '/5',
                            'initial' => $initial,
                            'bg' => 'linear-gradient(135deg, #F43F5E, #FB7185)',
                            'quote' => '"' . \Illuminate\Support\Str::limit($rev->comment, 165) . '"',
                        ];
                    }
                }
                if (count($testimonials) < 3) {
                    $testimonials = array_merge($testimonials, array_slice($fallbackTestimonials, count($testimonials)));
                }
                $testimonials = array_slice($testimonials, 0, 3);
            @endphp

            <div class="lp-testimonials">
                @foreach($testimonials as $t)
                    <article class="lp-testi-card lp-reveal">
                        <div class="lp-testi-head">
                            <div class="lp-testi-av" style="background: {{ $t['bg'] }};" aria-hidden="true">{{ $t['initial'] }}</div>
                            <div>
                                <strong>{{ $t['name'] }}</strong>
                                <span>{!! $t['specialty'] !!}</span>
                            </div>
                        </div>
                        <div class="lp-stars" role="img" aria-label="Rated 5 out of 5 stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                        <p class="lp-testi-quote">{!! $t['quote'] !!}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 5: THREE STEPS TO GO LIVE ==================== --}}
    <section class="lp-sec-soft lp-sec-pad" id="how-it-works" aria-labelledby="lpHowHeading">
        <div class="lp-container">
            <div class="lp-sec-head lp-reveal">
                <h2 id="lpHowHeading">Three steps to go live.</h2>
            </div>

            <div class="lp-steps-grid">
                <article class="lp-go-live-card lp-reveal">
                    <div class="lp-step-pill rose">01</div>
                    <h3>Setup your clinic</h3>
                    <p>Create your doctor profile, configure live availability slots, and customize intake and reminder settings.</p>
                </article>

                <article class="lp-go-live-card lp-reveal">
                    <div class="lp-step-pill blue">02</div>
                    <h3>Connect your workflow</h3>
                    <p>Enable ambient AI scribe, telehealth video &amp; phone visits, digital prescriptions, and automated billing.</p>
                </article>

                <article class="lp-go-live-card lp-reveal">
                    <div class="lp-step-pill sky">03</div>
                    <h3>Practice freely</h3>
                    <p>Share your booking link and manage patients across desktop, tablet, or clinic kiosk &mdash; MedCura AI handles the paperwork.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 6: INTERMISSION — QUICK ANSWERS (FAQ) ==================== --}}
    <section class="lp-sec-light" id="faq" aria-labelledby="lpFaqHeading" style="padding: 84px 0 64px;">
        <div class="lp-container">
            <div class="lp-sec-head lp-reveal">
                <h2 id="lpFaqHeading">Intermission &mdash; quick answers</h2>
            </div>

            <div class="lp-faq-list">
                <div class="lp-faq-item is-open lp-reveal">
                    <button type="button" class="lp-faq-trigger" aria-expanded="true" aria-controls="lpFaqPanel1" id="lpFaqBtn1">
                        <span>Is my patient data secure?</span>
                        <svg class="lp-faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="lp-faq-panel" id="lpFaqPanel1" role="region" aria-labelledby="lpFaqBtn1">
                        <div class="lp-faq-panel-inner">
                            <p>Yes. MedCura AI uses encrypted storage, encrypted backups, role-based access controls, and audit-friendly activity logs &mdash; built for HIPAA-conscious practices.</p>
                        </div>
                    </div>
                </div>

                <div class="lp-faq-item lp-reveal">
                    <button type="button" class="lp-faq-trigger" aria-expanded="false" aria-controls="lpFaqPanel2" id="lpFaqBtn2">
                        <span>Do I need a credit card to try it?</span>
                        <svg class="lp-faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="lp-faq-panel" id="lpFaqPanel2" role="region" aria-labelledby="lpFaqBtn2">
                        <div class="lp-faq-panel-inner">
                            <p>No. Start your free trial without a credit card and explore scheduling, ambient transcription, digital prescriptions, telehealth, and billing at your own pace.</p>
                        </div>
                    </div>
                </div>

                <div class="lp-faq-item lp-reveal">
                    <button type="button" class="lp-faq-trigger" aria-expanded="false" aria-controls="lpFaqPanel3" id="lpFaqBtn3">
                        <span>Can patients book online?</span>
                        <svg class="lp-faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="lp-faq-panel" id="lpFaqPanel3" role="region" aria-labelledby="lpFaqBtn3">
                        <div class="lp-faq-panel-inner">
                            <p>Yes. Patients can browse the Find a Doctor directory, pick from live availability slots, book online or as a guest, join video or phone consultations, and receive automated reminders.</p>
                        </div>
                    </div>
                </div>

                <div class="lp-faq-item lp-reveal">
                    <button type="button" class="lp-faq-trigger" aria-expanded="false" aria-controls="lpFaqPanel4" id="lpFaqBtn4">
                        <span>Does it work on mobile?</span>
                        <svg class="lp-faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="lp-faq-panel" id="lpFaqPanel4" role="region" aria-labelledby="lpFaqBtn4">
                        <div class="lp-faq-panel-inner">
                            <p>Yes. MedCura AI is cloud-based and fully responsive on desktop, tablet, and phone &mdash; plus dedicated self check-in kiosks for your clinic lobby.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 7: FINAL CTA BANNER ==================== --}}
    <section class="lp-final-cta-wrap" id="finale" aria-labelledby="lpFinaleHeading">
        <div class="lp-container">
            <div class="lp-final-cta lp-reveal">
                <h2 id="lpFinaleHeading">The finale is yours to write.</h2>
                <p>Join {{ number_format(max((int) ($stats['doctors'] ?? 0), 1)) }}+ healthcare professionals reclaiming their time with MedCura AI.</p>
                <div class="lp-final-ctas">
                    <a href="{{ route('register.doctor') }}" class="lp-btn-rose lp-btn-lg">Try MedCura AI Free</a>
                    <a href="{{ route('contact') }}" class="lp-btn-glass lp-btn-lg">Book a Live Demo</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 8: CLEAN LIGHT FOOTER ==================== --}}
    <footer class="lp-footer" role="contentinfo">
        <div class="lp-container">
            <div class="lp-footer-grid">
                <div>
                    <a href="{{ url('/') }}" class="lp-footer-brand" aria-label="MedCura AI Home">
                        <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                             alt="MedCura AI"
                             class="lp-footer-logo"
                             width="95"
                             height="58"
                             loading="lazy"
                             decoding="async">
                    </a>
                    <p class="lp-footer-tagline">The modern clinic workspace.</p>
                    <p class="lp-footer-desc">Patient care, scheduling, ambient AI documentation, prescriptions, telehealth, and billing in one secure practice platform.</p>
                </div>

                <div class="lp-footer-col">
                    <h4>Platform</h4>
                    <ul>
                        <li><a href="#platform">Smart Scheduling</a></li>
                        <li><a href="#ai-scribe">Ambient Transcription</a></li>
                        <li><a href="#platform">Digital Prescriptions</a></li>
                        <li><a href="#platform">Billing &amp; Invoicing</a></li>
                        <li><a href="#metrics">Practice Analytics</a></li>
                    </ul>
                </div>

                <div class="lp-footer-col">
                    <h4>For Doctors</h4>
                    <ul>
                        <li><a href="{{ route('register.doctor') }}">Start Free Trial</a></li>
                        <li><a href="{{ route('login') }}">Doctor Sign In</a></li>
                        <li><a href="{{ route('about') }}">About Platform</a></li>
                        <li><a href="{{ route('contact') }}">Book a Demo</a></li>
                        <li><a href="{{ route('contact') }}">Contact Support</a></li>
                    </ul>
                </div>

                <div class="lp-footer-col">
                    <h4>For Patients</h4>
                    <ul>
                        <li><a href="{{ route('doctors.index') }}">Find a Doctor</a></li>
                        <li><a href="{{ route('appointments.guest.lookup') }}">Manage Booking</a></li>
                        <li><a href="{{ route('login') }}">Patient Portal</a></li>
                        <li><a href="{{ route('register') }}">Create Account</a></li>
                    </ul>
                </div>

                <div class="lp-footer-col">
                    <h4>Guides &amp; Help</h4>
                    <ul>
                        <li><a href="#how-it-works">Getting Started</a></li>
                        <li><a href="#faq">Quick Answers</a></li>
                        <li><a href="{{ route('about') }}">Security Overview</a></li>
                        <li><a href="{{ route('contact') }}">Help Center</a></li>
                    </ul>
                </div>

                <div class="lp-footer-trust">
                    <div class="lp-trust-row"><span class="lp-trust-icon" aria-hidden="true">&#10003;</span> HIPAA-Conscious Design</div>
                    <div class="lp-trust-row"><span class="lp-trust-icon" aria-hidden="true">&#10003;</span> Encrypted Backups</div>
                    <div class="lp-trust-row"><span class="lp-trust-icon" aria-hidden="true">&#10003;</span> Role-Based Access</div>
                </div>
            </div>

            <div class="lp-footer-bottom">
                <span>&copy; {{ date('Y') }} MedCura AI. All rights reserved.</span>
                <div class="lp-footer-socials" aria-label="MedCura AI social links">
                    <a href="{{ route('contact') }}" aria-label="Contact MedCura AI">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                            <polyline points="22,6 12,13 2,6"/>
                        </svg>
                    </a>
                    <a href="{{ route('doctors.index') }}" aria-label="Find a doctor">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                        </svg>
                    </a>
                    <a href="{{ route('about') }}" aria-label="About MedCura AI">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </footer>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';
    document.documentElement.classList.add('js');

    var REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Mobile navigation drawer ---------- */
    var toggleBtn = document.getElementById('lpMobileToggle');
    var mobileMenu = document.getElementById('lpMobileMenu');
    if (toggleBtn && mobileMenu) {
        toggleBtn.addEventListener('click', function () {
            var isOpen = mobileMenu.classList.toggle('is-open');
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        mobileMenu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                mobileMenu.classList.remove('is-open');
                toggleBtn.setAttribute('aria-expanded', 'false');
            });
        });
    }

    /* ---------- Smooth anchor scrolling ---------- */
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (e) {
            var id = this.getAttribute('href');
            if (!id || id === '#') return;
            var target = document.querySelector(id);
            if (!target) return;
            e.preventDefault();
            target.scrollIntoView({ behavior: REDUCED ? 'auto' : 'smooth', block: 'start' });
        });
    });

    /* ---------- Section 2: Interactive Platform Stage ---------- */
    var sceneCards = Array.prototype.slice.call(document.querySelectorAll('[data-lp-scene]'));
    var scenePanels = Array.prototype.slice.call(document.querySelectorAll('[data-lp-panel]'));
    var miniNavs = Array.prototype.slice.call(document.querySelectorAll('[data-lp-mini]'));
    var liveBadge = document.getElementById('lpLiveBadge');

    var sceneLabels = {
        schedule: 'Smart Scheduling',
        transcribe: 'Ambient Scribe',
        prescribe: 'Digital Prescriptions',
        bill: 'Billing & Invoicing'
    };

    function setActiveScene(sceneKey) {
        sceneCards.forEach(function (card) {
            var active = card.getAttribute('data-lp-scene') === sceneKey;
            card.classList.toggle('is-active', active);
            card.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        scenePanels.forEach(function (panel) {
            panel.classList.toggle('is-active', panel.getAttribute('data-lp-panel') === sceneKey);
        });
        miniNavs.forEach(function (item) {
            item.classList.toggle('is-active', item.getAttribute('data-lp-mini') === sceneKey);
        });
        if (liveBadge && sceneLabels[sceneKey]) {
            liveBadge.textContent = sceneLabels[sceneKey];
        }
    }

    sceneCards.forEach(function (card, index) {
        var key = card.getAttribute('data-lp-scene');
        card.addEventListener('click', function () { setActiveScene(key); });
        card.addEventListener('mouseenter', function () {
            if (window.matchMedia('(hover: hover)').matches) setActiveScene(key);
        });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowRight') {
                e.preventDefault();
                var next = sceneCards[(index + 1) % sceneCards.length];
                var nextKey = next.getAttribute('data-lp-scene');
                setActiveScene(nextKey);
                next.focus();
            } else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
                e.preventDefault();
                var prev = sceneCards[(index - 1 + sceneCards.length) % sceneCards.length];
                var prevKey = prev.getAttribute('data-lp-scene');
                setActiveScene(prevKey);
                prev.focus();
            }
        });
    });

    /* ---------- Section 3: Assistant Steps ---------- */
    var stepItems = Array.prototype.slice.call(document.querySelectorAll('[data-lp-step]'));
    var builderStatus = document.getElementById('lpBuilderStatus');
    var stepMessages = {
        '1': '\u2713 Ambient audio connected \u2014 capturing consultation naturally',
        '2': '\u2713 Real-time processing \u2014 diarization & SOAP draft generated',
        '3': '\u2713 Draft mapped to patient EMR chart & ready for portal sync'
    };
    stepItems.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var step = btn.getAttribute('data-lp-step');
            stepItems.forEach(function (item) {
                var active = item === btn;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            if (builderStatus && stepMessages[step]) {
                builderStatus.textContent = stepMessages[step];
            }
        });
    });

    /* ---------- Section 6: FAQ Accordion ---------- */
    document.querySelectorAll('.lp-faq-item').forEach(function (item) {
        var trigger = item.querySelector('.lp-faq-trigger');
        if (!trigger) return;
        trigger.addEventListener('click', function () {
            var open = item.classList.toggle('is-open');
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    /* ---------- Scroll Reveal ---------- */
    var revealEls = document.querySelectorAll('.lp-reveal');
    if ('IntersectionObserver' in window && !REDUCED) {
        var ro = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    ro.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });
        revealEls.forEach(function (el) { ro.observe(el); });
    } else {
        revealEls.forEach(function (el) { el.classList.add('is-in'); });
    }
})();
</script>
@endpush
