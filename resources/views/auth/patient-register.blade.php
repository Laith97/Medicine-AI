@extends('layouts.public')

@section('title', 'Create Patient Account - MedCura AI')

@section('content')
<div class="gp-page">
    <section class="gp-auth-page">
        <div class="gp-container">
            <div class="gp-auth-shell is-narrow">
                <aside class="gp-auth-aside">
                    <div>
                        <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}"
                             alt="MedCura AI"
                             class="gp-auth-aside-logo"
                             width="104"
                             height="64"
                             decoding="async">
                        <h2>Your care, <span class="gp-gradient-text">all in one place.</span></h2>
                        <p>Create a patient account to book verified doctors, track appointments, and manage your health visits effortlessly.</p>
                        <ul class="gp-trust-list">
                            <li><span class="ck">&#10003;</span> <span>Instant booking with verified doctors</span></li>
                            <li><span class="ck">&#10003;</span> <span>Automated email &amp; SMS reminders</span></li>
                            <li><span class="ck">&#10003;</span> <span>Encrypted records &amp; private appointments</span></li>
                        </ul>
                    </div>
                    <div class="gp-auth-aside-foot">
                        Are you a clinician? <a href="{{ route('register.doctor') }}" style="color:#FDA4AF;font-weight:600;">Register as a doctor</a>
                    </div>
                </aside>

                <div class="gp-auth-card">
                    <div class="gp-auth-eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        Patient Portal
                    </div>
                    <h1 class="gp-auth-title">Create your patient account</h1>
                    <p class="gp-auth-subtitle">Book doctors and manage appointments in seconds.</p>

                    <form method="POST" action="{{ route('patient.register.store') }}">
                        @csrf

                        <div class="gp-form-row">
                            <div class="gp-form-group">
                                <label for="name" class="gp-label">Full name <span class="req">*</span></label>
                                <input id="name" name="name" type="text" required class="gp-input @error('name') is-invalid @enderror" placeholder="Jane Doe" value="{{ old('name') }}">
                                @error('name')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="gp-form-group">
                                <label for="email" class="gp-label">Email address <span class="req">*</span></label>
                                <input id="email" name="email" type="email" required class="gp-input @error('email') is-invalid @enderror" placeholder="you@example.com" value="{{ old('email') }}">
                                @error('email')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="gp-form-group">
                            <label for="phone" class="gp-label">Phone number</label>
                            <input id="phone" name="phone" type="tel" required class="gp-input @error('phone') is-invalid @enderror" placeholder="+1 234 567 890" value="{{ old('phone') }}">
                            @error('phone')<span class="gp-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="gp-form-row">
                            <div class="gp-form-group">
                                <label for="date_of_birth" class="gp-label">Date of birth <span class="req">*</span></label>
                                <input id="date_of_birth" name="date_of_birth" type="date" required class="gp-input @error('date_of_birth') is-invalid @enderror" max="{{ date('Y-m-d') }}" value="{{ old('date_of_birth') }}">
                                @error('date_of_birth')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="gp-form-group">
                                <label for="gender" class="gp-label">Gender <span class="req">*</span></label>
                                <select id="gender" name="gender" required class="gp-select @error('gender') is-invalid @enderror">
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
                                <label for="password" class="gp-label">Password <span class="req">*</span></label>
                                <div class="gp-input-wrap">
                                    <input id="password" name="password" type="password" required class="gp-input has-toggle @error('password') is-invalid @enderror" placeholder="Create password" onkeyup="checkPasswordStrength(this.value)">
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
                                <input id="password_confirmation" name="password_confirmation" type="password" required class="gp-input" placeholder="Repeat password">
                            </div>
                        </div>

                        <div class="gp-form-group" style="margin-top:4px;">
                            <label class="gp-check" for="terms">
                                <input id="terms" name="terms" type="checkbox" required>
                                <span>I agree to the <a href="#" style="color:#2563EB;font-weight:600;">Terms</a> and <a href="#" style="color:#2563EB;font-weight:600;">Privacy Policy</a></span>
                            </label>
                            @error('terms')<span class="gp-error">{{ $message }}</span>@enderror
                        </div>

                        <button type="submit" class="gp-btn gp-btn-dark gp-btn-lg gp-btn-block">
                            Create patient account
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
</script>
@endpush
