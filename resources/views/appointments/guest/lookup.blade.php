@extends('layouts.public')

@section('title', 'Find Your Appointments - MedCura AI')

@section('content')
<div class="gp-page">
    <section class="gp-hero" aria-labelledby="lookupHeading">
        <div class="gp-container-narrow">
            <div class="gp-hero-centered">
                <div class="gp-hero-badge">
                    <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                    Guest Appointment Portal
                </div>
                <h1 id="lookupHeading">
                    Find your <span class="gp-gradient-text">appointments.</span>
                </h1>
                <p class="gp-hero-sub">
                    Enter the email address you used when booking to view appointment details, reschedule guidance, or leave a review.
                </p>
            </div>
        </div>
    </section>

    <section class="gp-section gp-section-soft">
        <div class="gp-container-narrow">
            <div class="gp-split-even" style="align-items:start;">
                {{-- Search Card --}}
                <div class="gp-card gp-card-pad">
                    <div class="gp-card-head" style="margin-bottom:8px;">
                        <h2 class="gp-card-title">Look up your booking</h2>
                        <span class="gp-pill gp-pill-rose">Secure Lookup</span>
                    </div>
                    <p style="font-size:0.88rem;color:var(--lp-muted);margin-bottom:20px;">
                        We'll match bookings associated with your email address.
                    </p>

                    <form method="POST" action="{{ route('appointments.guest.search') }}">
                        @csrf
                        <div class="gp-form-group">
                            <label for="email" class="gp-label">Email address <span class="req">*</span></label>
                            <div class="gp-input-wrap">
                                <span class="gp-input-icon" aria-hidden="true">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-10 6L2 7"/></svg>
                                </span>
                                <input id="email"
                                       type="email"
                                       name="email"
                                       value="{{ old('email') }}"
                                       required
                                       autofocus
                                       class="gp-input has-icon @error('email') is-invalid @enderror"
                                       placeholder="Enter the email used to book">
                            </div>
                            @error('email')
                                <span class="gp-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                            <i class="fas fa-search"></i>
                            Find My Appointments
                        </button>
                    </form>

                    <div class="gp-divider">Want easier management?</div>
                    <div style="text-align:center;">
                        <a href="{{ route('patient.register') }}" class="gp-btn gp-btn-dark gp-btn-block">
                            Create Patient Account
                        </a>
                    </div>
                </div>

                {{-- Help Card --}}
                <div style="display:flex;flex-direction:column;gap:18px;">
                    <div class="gp-card-dark" style="padding:24px;">
                        <h3 style="font-size:1.02rem;color:#FFFFFF;margin-bottom:12px;">Need help finding a booking?</h3>
                        <ul class="gp-tip-list">
                            <li><span class="ck">&#10003;</span> <span>Use the exact email address you provided when booking.</span></li>
                            <li><span class="ck">&#10003;</span> <span>Check your spam or promotions folder for confirmation emails.</span></li>
                            <li><span class="ck">&#10003;</span> <span>Guest bookings are verified via a short token sent to your email.</span></li>
                            <li><span class="ck">&#10003;</span> <span>If you still can't find it, our support team can help.</span></li>
                        </ul>
                        <div style="margin-top:16px;padding-top:14px;border-top:1px solid rgba(255,255,255,0.09);">
                            <a href="{{ route('contact') }}" class="gp-btn gp-btn-glass gp-btn-sm gp-btn-block">Contact Support</a>
                        </div>
                    </div>

                    <div class="gp-card gp-card-pad" style="display:flex;gap:12px;align-items:center;">
                        <span class="gp-feat-icon cyan" aria-hidden="true"><i class="fas fa-user-md"></i></span>
                        <div>
                            <strong style="display:block;font-size:0.92rem;color:var(--lp-ink);">Need to book a doctor?</strong>
                            <a href="{{ route('doctors.index') }}" style="font-size:0.83rem;color:var(--lp-rose-deep);font-weight:600;">Browse our verified doctor directory &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
