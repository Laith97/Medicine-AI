@extends('layouts.public')

@section('title', 'Contact MedCura AI - Talk to Our Clinical Team')

@section('content')
<div class="gp-page">
    {{-- ==================== DARK HERO ==================== --}}
    <section class="gp-hero" aria-labelledby="contactHeroHeading">
        <div class="gp-container">
            <div class="gp-hero-inner">
                <div class="gp-hero-badge">
                    <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                    Fast clinical support &middot; Response within 2 hours on weekdays
                </div>
                <h1 id="contactHeroHeading">
                    Talk to our <span class="gp-gradient-text">clinical team.</span>
                </h1>
                <p class="gp-hero-sub">
                    Questions about AI clinical documentation, voice assistance, telehealth, or onboarding your practice? We answer with clinicians, not bots.
                </p>

                <div class="gp-hero-trust" aria-label="Support highlights">
                    <span class="gp-trust-item"><span class="gp-trust-check" aria-hidden="true">&#10003;</span> HIPAA-Conscious Design</span>
                    <span class="gp-trust-item"><span class="gp-trust-check" aria-hidden="true">&#10003;</span> Encrypted Messages</span>
                    <span class="gp-trust-item"><span class="gp-trust-check" aria-hidden="true">&#10003;</span> Medical &amp; AI Specialists</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== CONTACT FORM + DIRECT INFO ==================== --}}
    <section class="gp-section gp-section-soft" aria-labelledby="contactFormHeading">
        <div class="gp-container">
            @if(session('success'))
                <div class="gp-alert gp-alert-success" role="status">
                    <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="gp-alert gp-alert-error" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <div class="gp-split" style="grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);">
                {{-- Left: Form Card --}}
                <div class="gp-card gp-card-pad">
                    <div class="gp-card-head" style="margin-bottom:6px;">
                        <h2 id="contactFormHeading" style="font-size:1.35rem;color:var(--lp-ink);">Send a message</h2>
                        <span class="gp-pill gp-pill-rose">Avg reply &lt; 2 hrs</span>
                    </div>
                    <p style="font-size:0.88rem;color:var(--lp-muted);margin-bottom:22px;">
                        Fill out the form and our team will get back to you during business hours.
                    </p>

                    <form method="POST" action="{{ route('contact.store') }}">
                        @csrf
                        @if ($errors->any() && !$errors->has('error'))
                            <div class="gp-alert gp-alert-error" role="alert">
                                <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                                <span>Please review the highlighted fields and try again.</span>
                            </div>
                        @endif

                        <div class="gp-form-row">
                            <div class="gp-form-group">
                                <label for="contact_name" class="gp-label">Full name <span class="req">*</span></label>
                                <input id="contact_name" type="text" name="name" value="{{ old('name') }}" class="gp-input @error('name') is-invalid @enderror" required placeholder="Dr. Jane Smith">
                                @error('name')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="gp-form-group">
                                <label for="contact_email" class="gp-label">Email address <span class="req">*</span></label>
                                <input id="contact_email" type="email" name="email" value="{{ old('email') }}" class="gp-input @error('email') is-invalid @enderror" required placeholder="you@clinic.com">
                                @error('email')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="gp-form-row">
                            <div class="gp-form-group">
                                <label for="contact_phone" class="gp-label">Phone <span class="opt">(optional)</span></label>
                                <input id="contact_phone" type="text" name="phone" value="{{ old('phone') }}" class="gp-input @error('phone') is-invalid @enderror" placeholder="+1 234 567 890">
                                @error('phone')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="gp-form-group">
                                <label for="contact_service" class="gp-label">Topic</label>
                                <select id="contact_service" name="service" class="gp-select @error('service') is-invalid @enderror">
                                    <option value="">Select a topic</option>
                                    <option value="General Inquiry" {{ old('service') == 'General Inquiry' ? 'selected' : '' }}>General Inquiry</option>
                                    <option value="AI Diagnosis Support" {{ old('service') == 'AI Diagnosis Support' ? 'selected' : '' }}>AI Diagnosis Support</option>
                                    <option value="Voice Assistant Help" {{ old('service') == 'Voice Assistant Help' ? 'selected' : '' }}>Voice Assistant Help</option>
                                    <option value="Technical Support" {{ old('service') == 'Technical Support' ? 'selected' : '' }}>Technical Support</option>
                                    <option value="Demo Request" {{ old('service') == 'Demo Request' ? 'selected' : '' }}>Demo Request</option>
                                </select>
                            </div>
                        </div>

                        <div class="gp-form-group">
                            <label for="contact_subject" class="gp-label">Subject <span class="req">*</span></label>
                            <input id="contact_subject" type="text" name="subject" value="{{ old('subject') }}" class="gp-input @error('subject') is-invalid @enderror" required placeholder="How can we help your practice?">
                            @error('subject')<span class="gp-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="gp-form-group">
                            <label for="contact_message" class="gp-label">Message <span class="req">*</span></label>
                            <textarea id="contact_message" name="message" rows="5" class="gp-textarea @error('message') is-invalid @enderror" required placeholder="Tell us about your clinic workflow, needs, or questions...">{{ old('message') }}</textarea>
                            @error('message')<span class="gp-error">{{ $message }}</span>@enderror
                        </div>

                        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:6px;">
                            <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg">
                                Send message
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/></svg>
                            </button>
                            <span style="font-size:0.78rem;color:var(--lp-muted);display:inline-flex;align-items:center;gap:6px;">
                                <i class="fas fa-lock" style="color:var(--lp-emerald-deep);"></i>
                                Encrypted &amp; HIPAA-conscious handling
                            </span>
                        </div>
                    </form>
                </div>

                {{-- Right: Direct Contacts + Info Cards --}}
                <div style="display:flex;flex-direction:column;gap:18px;">
                    <div class="gp-card-dark" style="padding:24px;">
                        <h3 style="font-size:1.05rem;font-weight:700;color:#FFFFFF;margin-bottom:14px;">Direct contacts</h3>

                        <div class="gp-contact-direct-item">
                            <span class="gp-contact-direct-icon" aria-hidden="true"><i class="fas fa-envelope"></i></span>
                            <div>
                                <small>Email</small>
                                <strong>info@medcuraai.com</strong>
                            </div>
                        </div>

                        <div class="gp-contact-direct-item">
                            <span class="gp-contact-direct-icon" aria-hidden="true"><i class="fas fa-headset"></i></span>
                            <div>
                                <small>Support</small>
                                <strong>AI assistance &middot; Clinical help</strong>
                            </div>
                        </div>

                        <div class="gp-contact-direct-item">
                            <span class="gp-contact-direct-icon" aria-hidden="true"><i class="fas fa-brain"></i></span>
                            <div>
                                <small>Expertise</small>
                                <strong>Medical + AI specialists</strong>
                            </div>
                        </div>
                    </div>

                    <div class="gp-card gp-card-pad" style="text-align:center;">
                        <span class="gp-feat-icon rose" style="margin:0 auto 12px;" aria-hidden="true"><i class="fas fa-clock"></i></span>
                        <h3 style="font-size:0.98rem;color:var(--lp-ink);margin-bottom:5px;">Fast response</h3>
                        <p style="font-size:0.84rem;color:var(--lp-muted);line-height:1.5;">Average first reply under 2 hours on weekdays.</p>
                    </div>

                    <div class="gp-card gp-card-pad" style="display:flex;gap:12px;align-items:center;">
                        <span class="gp-feat-icon emerald" aria-hidden="true"><i class="fas fa-shield-alt"></i></span>
                        <div>
                            <h3 style="font-size:0.9rem;color:var(--lp-ink);margin-bottom:2px;">Privacy first</h3>
                            <p style="font-size:0.79rem;color:var(--lp-muted);line-height:1.45;">Encrypted storage, encrypted backups, and role-based access controls.</p>
                        </div>
                    </div>

                    <div class="gp-card gp-card-pad" style="padding:18px 20px;">
                        <h3 style="font-size:0.82rem;text-transform:uppercase;letter-spacing:0.07em;color:var(--lp-muted);margin-bottom:10px;font-family:var(--lp-font-body);font-weight:700;">Quick Links</h3>
                        <a href="{{ route('doctors.index') }}" class="gp-quick-action"><i class="fas fa-user-md" style="color:var(--lp-rose-deep);"></i> Find a Doctor</a>
                        <a href="{{ route('appointments.guest.lookup') }}" class="gp-quick-action"><i class="fas fa-calendar-check" style="color:var(--lp-cyan);"></i> Manage Booking</a>
                        <a href="{{ route('about') }}" class="gp-quick-action"><i class="fas fa-circle-info" style="color:var(--lp-emerald-deep);"></i> About Platform</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== FINAL CTA ==================== --}}
    <section class="gp-cta-banner-wrap">
        <div class="gp-container">
            <div class="gp-cta-banner">
                <h2>Ready to see MedCura AI in action?</h2>
                <p>Start a free trial without a credit card, or browse our live doctor directory as a patient.</p>
                <div class="gp-cta-actions">
                    <a href="{{ route('register.doctor') }}" class="lp-btn-rose lp-btn-lg">Try MedCura AI Free</a>
                    <a href="{{ route('doctors.index') }}" class="lp-btn-glass lp-btn-lg">Find a Doctor</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
