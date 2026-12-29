@extends('layouts.public')

@section('title', 'About MedCura AI - Modern Clinical Workspace')

@push('styles')
<style>
@media (max-width: 1024px) {
    .about-hero-grid { grid-template-columns: 1fr !important; gap: 28px !important; }
    .about-work-grid { grid-template-columns: 1fr !important; gap: 28px !important; }
}
.about-hero-card {
    background: rgba(13, 21, 40, 0.88);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 18px;
    padding: 24px;
    backdrop-filter: blur(12px);
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
}
.about-hero-card-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.07);
    margin-bottom: 10px;
}
.about-hero-card-row:last-child { margin-bottom: 0; }
.about-hero-card-row .ic {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 0.95rem;
}
.about-hero-card-row strong { display: block; color: #F8FAFC; font-size: 0.9rem; font-weight: 600; }
.about-hero-card-row span { display: block; color: #94A3B8; font-size: 0.78rem; margin-top: 1px; }
.about-step-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.about-step-row:last-child { border-bottom: none; }
.about-step-num {
    width: 30px;
    height: 30px;
    border-radius: 9px;
    background: rgba(244, 63, 94, 0.18);
    border: 1px solid rgba(244, 63, 94, 0.36);
    color: #FDA4AF;
    font-family: var(--lp-font-display);
    font-size: 0.76rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
</style>
@endpush

@section('content')
@php
    $accentOrder = ['rose', 'blue', 'cyan', 'emerald', 'violet', 'amber'];
@endphp
<div class="gp-page">
    {{-- ==================== DARK HERO ==================== --}}
    <section class="gp-hero" aria-labelledby="aboutHeroHeading">
        <div class="gp-container">
            <div class="about-hero-grid" style="display:grid;grid-template-columns:1.12fr 0.88fr;gap:36px;align-items:center;">
                <div>
                    <div class="gp-hero-badge">
                        <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                        About MedCura AI &mdash; Intelligent Medical Workspace
                    </div>
                    <h1 id="aboutHeroHeading">
                        Healthcare, <span class="gp-gradient-text">reimagined</span> with clarity.
                    </h1>
                    <p class="gp-hero-sub" style="margin-left:0;">
                        {{ $aboutTagline ?? 'MedCura AI unifies scheduling, ambient AI documentation, clinical decision support, digital prescriptions, and patient engagement in one calm, secure workspace.' }}
                    </p>

                    <div class="gp-hero-ctas">
                        <a href="{{ route('register.doctor') }}" class="lp-btn-rose lp-btn-lg">
                            Start free trial
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                        <a href="{{ route('doctors.index') }}" class="lp-btn-glass lp-btn-lg">
                            Browse doctors
                        </a>
                    </div>

                    <div class="gp-hero-trust" aria-label="Platform highlights">
                        <span class="gp-trust-item"><span class="gp-trust-check" aria-hidden="true">&#10003;</span> HIPAA-Conscious Design</span>
                        <span class="gp-trust-item"><span class="gp-trust-check" aria-hidden="true">&#10003;</span> Encrypted Storage &amp; Backups</span>
                        <span class="gp-trust-item"><span class="gp-trust-check" aria-hidden="true">&#10003;</span> Role-Based Access Control</span>
                        <span class="gp-trust-item"><span class="gp-trust-check" aria-hidden="true">&#10003;</span> 24/7 Cloud &amp; Mobile Access</span>
                    </div>
                </div>

                {{-- Right Dark Preview Card --}}
                <div class="about-hero-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:16px;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span style="width:8px;height:8px;border-radius:50%;background:#34D399;box-shadow:0 0 10px rgba(52,211,153,0.8);"></span>
                            <strong style="font-family:var(--lp-font-display);font-size:0.95rem;color:#FFFFFF;">One connected clinical stage</strong>
                        </div>
                        <span class="gp-pill gp-pill-dark">Live Workspace</span>
                    </div>

                    <div class="about-hero-card-row">
                        <span class="ic" style="background:rgba(244,63,94,0.18);color:#FDA4AF;"><i class="fas fa-microphone"></i></span>
                        <div>
                            <strong>Ambient Voice &amp; AI Scribe</strong>
                            <span>Natural consultations transcribed and structured into SOAP notes</span>
                        </div>
                    </div>
                    <div class="about-hero-card-row">
                        <span class="ic" style="background:rgba(56,189,248,0.18);color:#7DD3FC;"><i class="fas fa-calendar-alt"></i></span>
                        <div>
                            <strong>Smart Scheduling &amp; Telehealth</strong>
                            <span>Live slots, guest booking, reminders, and video/phone visits</span>
                        </div>
                    </div>
                    <div class="about-hero-card-row">
                        <span class="ic" style="background:rgba(52,211,153,0.18);color:#6EE7B7;"><i class="fas fa-file-prescription"></i></span>
                        <div>
                            <strong>Digital Prescriptions</strong>
                            <span>History-aware prescribing with interaction safety checks</span>
                        </div>
                    </div>
                    <div class="about-hero-card-row">
                        <span class="ic" style="background:rgba(139,92,246,0.2);color:#C4B5FD;"><i class="fas fa-shield-halved"></i></span>
                        <div>
                            <strong>Secure Practice Operations</strong>
                            <span>Billing &amp; invoicing, practice analytics, and audit-friendly logs</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== PLATFORM FEATURES ==================== --}}
    <section class="gp-section gp-section-white" aria-labelledby="aboutFeaturesHeading">
        <div class="gp-container">
            <div class="gp-sec-head">
                <span class="gp-sec-eyebrow">Platform Capabilities</span>
                <h2 id="aboutFeaturesHeading">One stage for the whole practice.</h2>
                <p>From intake to follow-up, every tool runs in one consistent, uncluttered workspace &mdash; built to reduce admin overhead so clinicians focus on patients.</p>
            </div>

            <div class="gp-grid gp-grid-3">
                @foreach($features ?? [] as $idx => $feature)
                    <article class="gp-feature-card">
                        <span class="gp-feat-icon {{ $accentOrder[$idx % count($accentOrder)] }}" aria-hidden="true">
                            <i class="{{ $feature['icon'] }}"></i>
                        </span>
                        <div>
                            <h3>{{ $feature['title'] }}</h3>
                            <p>{{ $feature['description'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ==================== LIVE PLATFORM NUMBERS ==================== --}}
    <section class="gp-section gp-section-soft" aria-label="Platform statistics">
        <div class="gp-container">
            <div class="gp-stats-strip">
                <div class="stat-item">
                    <strong>{{ number_format(max((int) ($stats['doctors'] ?? 0), 0)) }}+</strong>
                    <span>Doctors on platform</span>
                </div>
                <div class="stat-item">
                    <strong>{{ number_format(max((int) ($stats['appointments'] ?? 0), 0)) }}+</strong>
                    <span>Appointments managed</span>
                </div>
                <div class="stat-item">
                    <strong>{{ number_format(max((int) ($stats['patients'] ?? 0), 0)) }}+</strong>
                    <span>Patient profiles</span>
                </div>
                <div class="stat-item">
                    <strong>24/7</strong>
                    <span>Cloud &amp; mobile access</span>
                </div>
            </div>
            <p style="text-align:center;font-size:0.78rem;color:var(--lp-muted);margin-top:12px;">
                Live counts from the MedCura AI platform database.
            </p>
        </div>
    </section>

    {{-- ==================== DARK: WHAT WE DO ==================== --}}
    <section class="gp-section gp-section-dark" aria-labelledby="aboutWorkHeading">
        <div class="gp-container">
            <div class="about-work-grid" style="display:grid;grid-template-columns:1.15fr 0.85fr;gap:36px;align-items:start;">
                <div>
                    <span class="gp-sec-eyebrow">Our Focus</span>
                    <h2 id="aboutWorkHeading" style="font-size:clamp(1.65rem,3vw,2.2rem);color:#FFFFFF;margin-bottom:12px;">
                        {{ $whatWeDoTitle ?? 'What we do, clearly.' }}
                    </h2>
                    <p style="color:#94A3B8;font-size:0.95rem;line-height:1.65;margin-bottom:24px;">
                        {{ $whatWeDoDescription ?? 'MedCura AI gives doctors and patients a shared, reliable digital foundation for everyday care.' }}
                    </p>

                    <div style="display:grid;grid-template-columns:1fr;gap:10px;">
                        @foreach($whatWeDoFeatures ?? [] as $f)
                            <div style="display:flex;align-items:flex-start;gap:12px;padding:12px 14px;border-radius:12px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);">
                                <span style="width:34px;height:34px;border-radius:9px;background:rgba(56,189,248,0.14);border:1px solid rgba(56,189,248,0.26);color:#7DD3FC;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;font-size:0.86rem;">
                                    <i class="{{ $f['icon'] }}"></i>
                                </span>
                                <span style="font-size:0.88rem;color:#CBD5E1;line-height:1.55;">{{ $f['description'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Right: How it works card --}}
                <div class="gp-card-dark" style="padding:26px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;">
                        <h3 style="font-size:1.05rem;font-weight:700;color:#FFFFFF;">How it works</h3>
                        <span class="gp-pill" style="background:rgba(52,211,153,0.16);color:#6EE7B7;border:1px solid rgba(52,211,153,0.3);">5 Steps</span>
                    </div>
                    <p style="font-size:0.84rem;color:#94A3B8;line-height:1.55;margin-bottom:16px;">
                        A clean workflow from onboarding to daily patient care.
                    </p>

                    @php
                        $steps = [
                            ['01', 'user-plus', 'Register', 'Create a profile in seconds as a clinician or patient.'],
                            ['02', 'sliders', 'Setup', 'Configure availability, reminders, specialty, and clinical defaults.'],
                            ['03', 'stethoscope', 'Care', 'Run consultations with ambient scribe, telehealth, and copilot.'],
                            ['04', 'users', 'Manage', 'Track charts, prescriptions, billing, and follow-ups in one place.'],
                            ['05', 'chart-line', 'Grow', 'Use practice analytics and patient reviews to improve outcomes.'],
                        ];
                    @endphp

                    <div style="margin-bottom:20px;">
                        @foreach($steps as $s)
                            <div class="about-step-row">
                                <span class="about-step-num">{{ $s[0] }}</span>
                                <span style="width:24px;color:#7DD3FC;text-align:center;font-size:0.82rem;"><i class="fas fa-{{ $s[1] }}"></i></span>
                                <div>
                                    <strong style="display:block;font-size:0.87rem;color:#F8FAFC;">{{ $s[2] }}</strong>
                                    <span style="display:block;font-size:0.77rem;color:#94A3B8;line-height:1.4;">{{ $s[3] }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('register.doctor') }}" class="gp-btn gp-btn-rose gp-btn-block">
                        Get started free
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== SECURITY & PRINCIPLES ==================== --}}
    <section class="gp-section gp-section-white" aria-labelledby="aboutSecurityHeading">
        <div class="gp-container">
            <div class="gp-sec-head">
                <span class="gp-sec-eyebrow">Trust &amp; Architecture</span>
                <h2 id="aboutSecurityHeading">Built for privacy, reliability, and clarity.</h2>
                <p>We keep clinical data protected with layered security practices and transparent, role-aware workflows.</p>
            </div>

            <div class="gp-grid gp-grid-3">
                <article class="gp-card gp-card-pad">
                    <span class="gp-feat-icon rose" style="margin-bottom:14px;" aria-hidden="true"><i class="fas fa-lock"></i></span>
                    <h3 style="font-size:1rem;color:var(--lp-ink);margin-bottom:6px;">Encrypted Storage &amp; Backups</h3>
                    <p style="font-size:0.87rem;color:var(--lp-muted);line-height:1.58;">Sensitive records and backups are encrypted in transit and at rest to protect patient confidentiality.</p>
                </article>
                <article class="gp-card gp-card-pad">
                    <span class="gp-feat-icon blue" style="margin-bottom:14px;" aria-hidden="true"><i class="fas fa-user-shield"></i></span>
                    <h3 style="font-size:1rem;color:var(--lp-ink);margin-bottom:6px;">Role-Based Access Control</h3>
                    <p style="font-size:0.87rem;color:var(--lp-muted);line-height:1.58;">Doctors, patients, staff sub-users, and administrators each see only the records and tools relevant to their role.</p>
                </article>
                <article class="gp-card gp-card-pad">
                    <span class="gp-feat-icon emerald" style="margin-bottom:14px;" aria-hidden="true"><i class="fas fa-clipboard-check"></i></span>
                    <h3 style="font-size:1rem;color:var(--lp-ink);margin-bottom:6px;">Audit-Friendly Logs</h3>
                    <p style="font-size:0.87rem;color:var(--lp-muted);line-height:1.58;">Activity logging and secure session controls help practices maintain HIPAA-conscious compliance oversight.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- ==================== FINAL CTA ==================== --}}
    <section class="gp-cta-banner-wrap">
        <div class="gp-container">
            <div class="gp-cta-banner">
                <h2>The finale is yours to write.</h2>
                <p>Bring scheduling, ambient AI documentation, prescriptions, and patient engagement together in one modern practice workspace.</p>
                <div class="gp-cta-actions">
                    <a href="{{ route('register.doctor') }}" class="lp-btn-rose lp-btn-lg">Try MedCura AI Free</a>
                    <a href="{{ route('contact') }}" class="lp-btn-glass lp-btn-lg">Book a Live Demo</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
