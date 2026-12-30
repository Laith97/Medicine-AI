@extends('layouts.public')

@section('title', 'Create Account - MedCura AI')

@section('content')
<div class="gp-page">
    <section class="gp-auth-page">
        <div class="gp-container">
            <div class="gp-auth-shell is-wide">
                {{-- Left: Brand Showcase --}}
                <aside class="gp-auth-aside">
                    <div>
                        <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                             alt="MedCura AI"
                             class="gp-auth-aside-logo"
                             width="104"
                             height="64"
                             decoding="async">
                        <h2>Start your story with <span class="gp-gradient-text">MedCura AI.</span></h2>
                        <p>Whether you run a clinic or manage your family's care, choose your role to get started in minutes.</p>

                        <ul class="gp-trust-list">
                            <li><span class="ck">&#10003;</span> <span><strong style="color:#F8FAFC;">For Doctors:</strong> Free trial, no credit card required</span></li>
                            <li><span class="ck">&#10003;</span> <span>Ambient transcription, scheduling &amp; e-prescribing</span></li>
                            <li><span class="ck">&#10003;</span> <span><strong style="color:#F8FAFC;">For Patients:</strong> Instant booking &amp; appointment reminders</span></li>
                            <li><span class="ck">&#10003;</span> <span>Encrypted records &amp; role-based privacy controls</span></li>
                        </ul>
                    </div>

                    <div class="gp-auth-aside-foot">
                        Already registered? <a href="{{ route('login') }}" style="color:#FDA4AF;font-weight:600;">Sign in here</a>
                    </div>
                </aside>

                {{-- Right: Registration Form with Role Switcher --}}
                <div class="gp-auth-card">
                    <div class="gp-auth-eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        Create Your Account
                    </div>
                    <h1 class="gp-auth-title">Choose how you'll use MedCura</h1>
                    <p class="gp-auth-subtitle">Select your role below &mdash; fields adapt automatically.</p>

                    <div class="gp-role-tabs" role="tablist" aria-label="Account type">
                        <button type="button" class="gp-role-btn is-active" role="tab" aria-selected="true" data-role="doctor" onclick="switchRole('doctor')">
                            <i class="fas fa-user-doctor" aria-hidden="true"></i>
                            Healthcare Professional
                        </button>
                        <button type="button" class="gp-role-btn" role="tab" aria-selected="false" data-role="patient" onclick="switchRole('patient')">
                            <i class="fas fa-user-injured" aria-hidden="true"></i>
                            Patient
                        </button>
                    </div>

                    {{-- Doctor Registration Form --}}
                    <div id="doctor-form" class="gp-form-section is-active">
                        <form method="POST" action="{{ route('register') }}">
                            @csrf

                            <div class="gp-form-row">
                                <div class="gp-form-group">
                                    <label for="doc_name" class="gp-label">Full name <span class="req">*</span></label>
                                    <input id="doc_name" type="text" name="name" class="gp-input @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="Dr. Jane Smith">
                                    @error('name')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                                <div class="gp-form-group">
                                    <label for="doc_email" class="gp-label">Email address <span class="req">*</span></label>
                                    <input id="doc_email" type="email" name="email" class="gp-input @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="you@clinic.com">
                                    @error('email')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="gp-form-row">
                                <div class="gp-form-group">
                                    <label for="doc_phone" class="gp-label">Phone <span class="req">*</span></label>
                                    <input id="doc_phone" type="tel" name="phone" class="gp-input @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required placeholder="+1 234 567 890" pattern="^\+?[1-9]\d{1,14}$">
                                    @error('phone')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                                <div class="gp-form-group">
                                    <label for="specialty_select" class="gp-label">Medical specialty <span class="req">*</span></label>
                                    <select class="gp-select @error('specialty') is-invalid @enderror" name="specialty_select" id="specialty_select" onchange="toggleCustom()">
                                        <option value="">Select specialty</option>
                                        <option value="General Practitioner">General Practitioner</option>
                                        <option value="Internal Medicine">Internal Medicine</option>
                                        <option value="Cardiology">Cardiology</option>
                                        <option value="Pediatrics">Pediatrics</option>
                                        <option value="General Surgery">General Surgery</option>
                                        <option value="Dentist">Dentist / Dental Surgery</option>
                                        <option value="Dentistry">Dentistry</option>
                                        <option value="Dental">Dental Medicine</option>
                                        <option value="other">Other (specify)</option>
                                    </select>
                                    <div id="custom_specialty_container" style="display:none;margin-top:8px;">
                                        <input type="text" name="custom_specialty" id="custom_specialty" class="gp-input" placeholder="Enter specialty">
                                    </div>
                                    <input type="hidden" name="specialty" id="specialty" value="{{ old('specialty') }}">
                                    @error('specialty')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="gp-form-row">
                                <div class="gp-form-group">
                                    <label for="doctor_password" class="gp-label">Password <span class="req">*</span></label>
                                    <div class="gp-input-wrap">
                                        <input type="password" name="password" id="doctor_password" class="gp-input has-toggle @error('password') is-invalid @enderror" required placeholder="Create a strong password" onkeyup="checkStrength(this.value,'doctor')">
                                        <button type="button" class="gp-password-toggle" aria-label="Show password" onclick="gpTogglePassword('doctor_password', this)">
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
                                        <small id="doctor-strength" class="gp-strength-text">Enter a password</small>
                                    </div>
                                    @error('password')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>

                                <div class="gp-form-group">
                                    <label for="doctor_password_confirmation" class="gp-label">Confirm password <span class="req">*</span></label>
                                    <input type="password" name="password_confirmation" id="doctor_password_confirmation" class="gp-input" required placeholder="Repeat password">
                                </div>
                            </div>

                            <input type="hidden" name="selected_plan" value="free">
                            <input type="hidden" name="selected_billing" value="monthly">

                            <div class="gp-form-group" style="margin-top:6px;">
                                <label class="gp-check" for="terms_doctor">
                                    <input type="checkbox" id="terms_doctor" required>
                                    <span>I agree to the <a href="#" style="color:var(--lp-rose-deep);font-weight:600;">Terms of Service</a> and <a href="#" style="color:var(--lp-rose-deep);font-weight:600;">Privacy Policy</a></span>
                                </label>
                            </div>

                            <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                                Create professional account
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </button>
                        </form>
                    </div>

                    {{-- Patient Registration Form --}}
                    <div id="patient-form" class="gp-form-section">
                        <form method="POST" action="{{ route('patient.register.store') }}">
                            @csrf

                            <div class="gp-form-row">
                                <div class="gp-form-group">
                                    <label for="pat_name" class="gp-label">Full name <span class="req">*</span></label>
                                    <input id="pat_name" type="text" name="name" class="gp-input @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="Jane Doe">
                                    @error('name')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                                <div class="gp-form-group">
                                    <label for="pat_email" class="gp-label">Email address <span class="req">*</span></label>
                                    <input id="pat_email" type="email" name="email" class="gp-input @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="you@example.com">
                                    @error('email')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="gp-form-group">
                                <label for="pat_phone" class="gp-label">Phone number <span class="req">*</span></label>
                                <input id="pat_phone" type="tel" name="phone" class="gp-input @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required placeholder="+1 234 567 890">
                                @error('phone')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="gp-form-row">
                                <div class="gp-form-group">
                                    <label for="date_of_birth" class="gp-label">Date of birth <span class="req">*</span></label>
                                    <input id="date_of_birth" type="date" name="date_of_birth" class="gp-input @error('date_of_birth') is-invalid @enderror" max="{{ date('Y-m-d') }}" value="{{ old('date_of_birth') }}" required>
                                    @error('date_of_birth')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                                <div class="gp-form-group">
                                    <label for="gender" class="gp-label">Gender <span class="req">*</span></label>
                                    <select id="gender" name="gender" class="gp-select @error('gender') is-invalid @enderror" required>
                                        <option value="">Select</option>
                                        <option value="male" {{ old('gender')=='male'?'selected':'' }}>Male</option>
                                        <option value="female" {{ old('gender')=='female'?'selected':'' }}>Female</option>
                                        <option value="other" {{ old('gender')=='other'?'selected':'' }}>Other</option>
                                    </select>
                                    @error('gender')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="gp-form-row">
                                <div class="gp-form-group">
                                    <label for="patient_password" class="gp-label">Password <span class="req">*</span></label>
                                    <div class="gp-input-wrap">
                                        <input type="password" name="password" id="patient_password" class="gp-input has-toggle @error('password') is-invalid @enderror" required placeholder="Create password" onkeyup="checkStrength(this.value,'patient')">
                                        <button type="button" class="gp-password-toggle" aria-label="Show password" onclick="gpTogglePassword('patient_password', this)">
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
                                        <small id="patient-strength" class="gp-strength-text">Enter a password</small>
                                    </div>
                                    @error('password')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>

                                <div class="gp-form-group">
                                    <label for="patient_password_confirmation" class="gp-label">Confirm password <span class="req">*</span></label>
                                    <input type="password" name="password_confirmation" id="patient_password_confirmation" class="gp-input" required placeholder="Repeat password">
                                </div>
                            </div>

                            <div class="gp-form-group" style="margin-top:6px;">
                                <label class="gp-check" for="terms_patient">
                                    <input type="checkbox" name="terms" id="terms_patient" required>
                                    <span>I agree to the <a href="#" style="color:#2563EB;font-weight:600;">Terms of Service</a> and <a href="#" style="color:#2563EB;font-weight:600;">Privacy Policy</a></span>
                                </label>
                                @error('terms')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>

                            <button type="submit" class="gp-btn gp-btn-dark gp-btn-lg gp-btn-block">
                                Create patient account
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </button>
                        </form>
                    </div>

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
function switchRole(role) {
    document.querySelectorAll('.gp-role-btn').forEach(function (b) {
        var active = b.getAttribute('data-role') === role;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('.gp-form-section').forEach(function (s) {
        s.classList.remove('is-active');
    });
    var target = document.getElementById(role + '-form');
    if (target) target.classList.add('is-active');
    if (window.history && window.history.replaceState) {
        var url = new URL(window.location.href);
        url.searchParams.set('role', role);
        history.replaceState(null, '', url.pathname + url.search);
    }
}

(function () {
    var params = new URLSearchParams(window.location.search);
    var role = params.get('role');
    if (role === 'patient') switchRole('patient');
    var oldRole = "{{ old('gender') ? 'patient' : (old('specialty') ? 'doctor' : '') }}";
    if (oldRole) switchRole(oldRole);
})();

function checkStrength(p, role) {
    var container = document.getElementById(role + '-form');
    if (!container) return;
    var bars = container.querySelectorAll('.gp-strength-bar');
    var text = document.getElementById(role + '-strength');
    var s = 0;
    if (p.length >= 8) s++;
    if (p.match(/[a-z]/) && p.match(/[A-Z]/)) s++;
    if (p.match(/[0-9]/)) s++;
    if (p.match(/[^a-zA-Z0-9]/)) s++;
    var labels = ['Enter a password', 'Weak', 'Fair', 'Good', 'Strong'];
    var cls = ['', 'weak', 'fair', 'good', 'strong'];
    bars.forEach(function (b, i) {
        b.className = 'gp-strength-bar' + (i < s ? ' ' + cls[s] : '');
    });
    if (text) {
        text.textContent = labels[s];
        text.className = 'gp-strength-text' + (cls[s] ? ' ' + cls[s] : '');
    }
}

function toggleCustom() {
    var s = document.getElementById('specialty_select');
    var c = document.getElementById('custom_specialty_container');
    var i = document.getElementById('custom_specialty');
    var h = document.getElementById('specialty');
    if (!s || !c || !h) return;
    if (s.value === 'other') {
        c.style.display = 'block';
        h.value = '';
    } else {
        c.style.display = 'none';
        h.value = s.value;
    }
}

document.getElementById('custom_specialty')?.addEventListener('input', function () {
    document.getElementById('specialty').value = this.value;
});
</script>
@endpush
