@extends('layouts.public')

@section('title', 'Register - MedCura AI')

@section('content')
<div class="gp-page">
    <section class="gp-auth-page">
        <div class="gp-container">
            <div class="gp-auth-shell">
                <aside class="gp-auth-aside">
                    <div>
                        <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                             alt="MedCura AI"
                             class="gp-auth-aside-logo"
                             width="104"
                             height="64"
                             decoding="async">
                        <h2>Built for modern <span class="gp-gradient-text">clinicians.</span></h2>
                        <p>Join MedCura AI to access ambient transcription, smart scheduling, prescriptions, and patient management.</p>
                        <ul class="gp-trust-list">
                            <li><span class="ck">&#10003;</span> <span>Free trial &mdash; no credit card required</span></li>
                            <li><span class="ck">&#10003;</span> <span>Ambient AI clinical documentation</span></li>
                            <li><span class="ck">&#10003;</span> <span>Encrypted backups &amp; role-based access</span></li>
                        </ul>
                    </div>
                    <div class="gp-auth-aside-foot">
                        Looking for patient signup? <a href="{{ route('patient.register') }}" style="color:#FDA4AF;font-weight:600;">Create a patient account</a>
                    </div>
                </aside>

                <div class="gp-auth-card">
                    <div class="gp-auth-eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        Healthcare Professional
                    </div>
                    <h1 class="gp-auth-title">Create your account</h1>
                    <p class="gp-auth-subtitle">Start your free trial in under two minutes.</p>

                    <form method="POST" action="{{ route('register') }}">
                        @csrf

                        <div class="gp-form-row">
                            <div class="gp-form-group">
                                <label for="name" class="gp-label">Full name <span class="req">*</span></label>
                                <input id="name" type="text" name="name" class="gp-input @error('name') is-invalid @enderror" value="{{ old('name') }}" required autofocus placeholder="Dr. Jane Smith">
                                @error('name')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="gp-form-group">
                                <label for="email" class="gp-label">Email address <span class="req">*</span></label>
                                <input id="email" type="email" name="email" class="gp-input @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="you@clinic.com">
                                @error('email')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="gp-form-group">
                            <label for="phone" class="gp-label">Phone number <span class="req">*</span></label>
                            <input id="phone" type="tel" name="phone" class="gp-input @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required placeholder="+1 234 567 890" pattern="^\+?[1-9]\d{1,14}$">
                            <span class="gp-help">Include country code for SMS appointment reminders.</span>
                            @error('phone')<span class="gp-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="gp-form-row">
                            <div class="gp-form-group">
                                <label for="password" class="gp-label">Password <span class="req">*</span></label>
                                <div class="gp-input-wrap">
                                    <input id="password" type="password" name="password" class="gp-input has-toggle @error('password') is-invalid @enderror" required placeholder="Create a strong password" onkeyup="checkPasswordStrength(this.value)">
                                    <button type="button" class="gp-password-toggle" aria-label="Show password" onclick="gpTogglePassword('password', this)">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="gp-strength">
                                    <div class="gp-strength-bars">
                                        <div class="gp-strength-bar"></div>
                                        <div class="gp-strength-bar"></div>
                                        <div class="gp-strength-bar"></div>
                                        <div class="gp-strength-bar"></div>
                                    </div>
                                    <small id="password-strength-text" class="gp-strength-text">Enter a password</small>
                                </div>
                                @error('password')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="gp-form-group">
                                <label for="password_confirmation" class="gp-label">Confirm password <span class="req">*</span></label>
                                <div class="gp-input-wrap">
                                    <input id="password_confirmation" type="password" name="password_confirmation" class="gp-input has-toggle" required placeholder="Repeat password">
                                    <button type="button" class="gp-password-toggle" aria-label="Show password" onclick="gpTogglePassword('password_confirmation', this)">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="gp-form-group">
                            <label for="specialty_select" class="gp-label">Medical specialty <span class="req">*</span></label>
                            <select class="gp-select @error('specialty') is-invalid @enderror" name="specialty_select" id="specialty_select" onchange="toggleCustomSpecialty()">
                                <option value="">Select your specialty</option>
                                <optgroup label="General &amp; Internal Medicine">
                                    <option value="General Practitioner">General Practitioner / Family Medicine</option>
                                    <option value="Internal Medicine">Internal Medicine</option>
                                </optgroup>
                                <optgroup label="Cardiology &amp; Subspecialties">
                                    <option value="Cardiology">Cardiology</option>
                                    <option value="Pulmonology">Pulmonology</option>
                                    <option value="Gastroenterology">Gastroenterology</option>
                                    <option value="Nephrology">Nephrology</option>
                                    <option value="Endocrinology">Endocrinology</option>
                                    <option value="Dermatology">Dermatology</option>
                                </optgroup>
                                <optgroup label="Surgery">
                                    <option value="General Surgery">General Surgery</option>
                                    <option value="Orthopedic Surgery">Orthopedic Surgery</option>
                                    <option value="Urology">Urology</option>
                                    <option value="ENT">ENT / Otolaryngology</option>
                                    <option value="Ophthalmic Surgery">Ophthalmic Surgery</option>
                                </optgroup>
                                <optgroup label="Pediatrics &amp; Women's Health">
                                    <option value="Pediatrics">Pediatrics</option>
                                    <option value="Obstetrics & Gynecology">Obstetrics &amp; Gynecology</option>
                                </optgroup>
                                <optgroup label="Dental">
                                    <option value="Dentist">Dentist / Dental Surgery</option>
                                    <option value="Dentistry">Dentistry</option>
                                    <option value="Dental">Dental Medicine</option>
                                </optgroup>
                                <optgroup label="Other">
                                    <option value="other">Other (specify)</option>
                                </optgroup>
                            </select>
                            <div id="custom_specialty_container" style="display:none;margin-top:8px;">
                                <input type="text" name="custom_specialty" id="custom_specialty" class="gp-input" placeholder="Enter specialty" value="{{ old('custom_specialty') }}">
                            </div>
                            <input type="hidden" name="specialty" id="specialty" value="{{ old('specialty') }}">
                            @error('specialty')<span class="gp-error">{{ $message }}</span>@enderror
                        </div>

                        <input type="hidden" name="selected_plan" value="free">
                        <input type="hidden" name="selected_billing" value="monthly">

                        <div class="gp-form-group" style="margin-top:4px;">
                            <label class="gp-check" for="terms">
                                <input type="checkbox" id="terms" required>
                                <span>I agree to the <a href="#" style="color:var(--lp-rose-deep);font-weight:600;">Terms</a> and <a href="#" style="color:var(--lp-rose-deep);font-weight:600;">Privacy Policy</a></span>
                            </label>
                        </div>

                        <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                            Create account
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </form>

                    <div class="gp-auth-footer-link">
                        Already have an account?
                        <a href="{{ route('login') }}">Sign in</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function checkPasswordStrength(p) {
    var b = document.querySelectorAll('.gp-strength-bar');
    var t = document.getElementById('password-strength-text');
    var s = 0;
    if (p.length >= 8) s++;
    if (p.match(/[a-z]/) && p.match(/[A-Z]/)) s++;
    if (p.match(/[0-9]/)) s++;
    if (p.match(/[^a-zA-Z0-9]/)) s++;
    var l = ['Enter a password', 'Weak', 'Fair', 'Good', 'Strong'];
    var c = ['', 'weak', 'fair', 'good', 'strong'];
    b.forEach(function (e, i) {
        e.className = 'gp-strength-bar' + (i < s ? ' ' + c[s] : '');
    });
    if (t) {
        t.className = 'gp-strength-text' + (c[s] ? ' ' + c[s] : '');
        t.textContent = l[s];
    }
}
function toggleCustomSpecialty() {
    var s = document.getElementById('specialty_select');
    var c = document.getElementById('custom_specialty_container');
    var i = document.getElementById('custom_specialty');
    var h = document.getElementById('specialty');
    if (!s || !c || !i || !h) return;
    if (s.value === 'other') {
        c.style.display = 'block';
        i.required = true;
        h.value = '';
    } else {
        c.style.display = 'none';
        i.required = false;
        h.value = s.value;
    }
}
document.addEventListener('DOMContentLoaded', function () {
    var s = document.getElementById('specialty_select');
    var c = document.getElementById('custom_specialty');
    var h = document.getElementById('specialty');
    if (c) c.addEventListener('input', function () { if (s && s.value === 'other') h.value = c.value; });
    var f = document.querySelector('form');
    if (f) f.addEventListener('submit', function (e) {
        if (s && s.value === 'other' && !c.value.trim()) { e.preventDefault(); c.focus(); c.classList.add('is-invalid'); }
        else if (h) { h.value = (s && s.value === 'other') ? c.value.trim() : (s ? s.value : ''); }
    });
});
</script>
@endpush
