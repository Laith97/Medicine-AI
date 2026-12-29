@extends('layouts.public')

@section('title', 'Your Review - MedCura AI')

@section('content')
@php
    $hasDocImg = $appointment->doctor->profile_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($appointment->doctor->profile_image);
    $rating = (int) $appointment->review->rating;
    $rawDocName = trim((string) $appointment->doctor->user->name);
    $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
    $ratingWord = match($rating) {
        5 => 'Excellent',
        4 => 'Very Good',
        3 => 'Good',
        2 => 'Fair',
        default => 'Poor',
    };
@endphp

<div class="gp-page">
    <section class="gp-hero" aria-labelledby="guestReviewHeading">
        <div class="gp-container-narrow">
            <a href="{{ route('appointments.guest.show', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}" class="gp-breadcrumb">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to Appointment
            </a>
            <div class="gp-hero-centered">
                <div class="gp-hero-badge">
                    <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                    Submitted Feedback
                </div>
                <h1 id="guestReviewHeading">
                    Your <span class="gp-gradient-text">review.</span>
                </h1>
                <p class="gp-hero-sub">
                    Thank you for reviewing {{ $doctorName }}.
                </p>
            </div>
        </div>
    </section>

    <section class="gp-section gp-section-soft">
        <div class="gp-container-sm" style="max-width:760px;">
            <div class="gp-card gp-card-pad">
                {{-- Doctor Summary --}}
                <div style="display:flex;align-items:center;gap:14px;padding-bottom:18px;margin-bottom:22px;border-bottom:1px solid var(--lp-border-light);flex-wrap:wrap;">
                    <div class="gp-doc-avatar" style="width:58px;height:58px;transform:none;border-width:2px;box-shadow:0 3px 10px rgba(15,23,42,0.1);">
                        @if($hasDocImg)
                            <img src="{{ asset('storage/' . $appointment->doctor->profile_image) }}" alt="{{ $appointment->doctor->user->name }}">
                        @else
                            <i class="fas fa-user-md"></i>
                        @endif
                    </div>
                    <div>
                        <strong style="display:block;font-family:var(--lp-font-display);font-size:1.05rem;color:var(--lp-ink);">{{ $doctorName }}</strong>
                        <span style="display:block;font-size:0.83rem;font-weight:600;color:var(--lp-rose-deep);">{{ $appointment->doctor->specialty->name ?? 'General Practice' }}</span>
                        <span style="display:block;font-size:0.78rem;color:var(--lp-muted);margin-top:2px;">Appointment: {{ $appointment->appointment_date->format('M j, Y') }}</span>
                    </div>
                </div>

                <div style="display:flex;flex-direction:column;gap:20px;">
                    {{-- Rating --}}
                    <div>
                        <span class="gp-label" style="margin-bottom:8px;">Your Rating</span>
                        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                            <span class="gp-stars" style="font-size:1.2rem;" aria-label="{{ $rating }} out of 5 stars">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="{{ $i <= $rating ? 'fas' : 'far' }} fa-star {{ $i <= $rating ? '' : 'star-off' }}"></i>
                                @endfor
                            </span>
                            <strong style="font-family:var(--lp-font-display);font-size:1.05rem;color:var(--lp-ink);">{{ $rating }}/5</strong>
                            <span class="gp-pill gp-pill-amber">{{ $ratingWord }}</span>
                        </div>
                    </div>

                    {{-- Comment --}}
                    @if($appointment->review->comment)
                        <div>
                            <span class="gp-label" style="margin-bottom:8px;">Your Review</span>
                            <blockquote style="margin:0;padding:16px 18px;border-radius:12px;background:#F8FAFC;border:1px solid #E2E8F0;font-size:0.93rem;color:#334155;line-height:1.65;">
                                &ldquo;{{ $appointment->review->comment }}&rdquo;
                            </blockquote>
                        </div>
                    @endif

                    {{-- Review Details --}}
                    <div class="gp-detail-grid" style="padding-top:18px;border-top:1px solid var(--lp-border-light);">
                        <div class="gp-detail-item">
                            <span class="lbl">Reviewer</span>
                            <span class="val">
                                @if($appointment->review->is_anonymous)
                                    Anonymous
                                @else
                                    {{ $appointment->review->guest_name ?: 'Guest User' }}
                                @endif
                            </span>
                        </div>
                        <div class="gp-detail-item">
                            <span class="lbl">Review Date</span>
                            <span class="val">{{ $appointment->review->created_at->format('M j, Y g:i A') }}</span>
                        </div>
                        <div class="gp-detail-item">
                            <span class="lbl">Status</span>
                            <span class="val">
                                @if($appointment->review->is_verified)
                                    <span class="gp-pill gp-pill-emerald">Verified &amp; Published</span>
                                @else
                                    <span class="gp-pill gp-pill-amber">Pending Verification</span>
                                @endif
                            </span>
                        </div>
                        <div class="gp-detail-item">
                            <span class="lbl">Source</span>
                            <span class="val">{{ ucfirst($appointment->review->source ?? 'MedCura') }} Review</span>
                        </div>
                    </div>

                    @if(!$appointment->review->is_verified)
                        <div class="gp-alert gp-alert-warning" style="margin-bottom:0;">
                            <i class="fas fa-exclamation-triangle" style="margin-top:2px;"></i>
                            <div>
                                <strong style="display:block;margin-bottom:2px;">Verification Required</strong>
                                <span>Your review is pending verification. Check your email for a verification link to publish it. Didn't receive it? Check spam or contact support.</span>
                            </div>
                        </div>
                    @endif

                    @if($appointment->review->posted_to_google)
                        <div class="gp-alert gp-alert-success" style="margin-bottom:0;">
                            <i class="fab fa-google" style="margin-top:2px;"></i>
                            <div>
                                <strong style="display:block;margin-bottom:2px;">Posted to Google Reviews</strong>
                                <span>Your review was posted to Google Reviews on {{ $appointment->review->google_posted_at?->format('M j, Y') ?? 'recently' }}.</span>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Actions --}}
                <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:24px;padding-top:20px;border-top:1px solid var(--lp-border-light);">
                    <a href="{{ route('appointments.guest.show', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}"
                       class="gp-btn gp-btn-outline" style="flex:1;">
                        <i class="fas fa-arrow-left"></i> Back to Appointment
                    </a>
                    <a href="{{ route('appointments.guest.lookup') }}"
                       class="gp-btn gp-btn-rose" style="flex:1;">
                        <i class="fas fa-list"></i> Look Up Appointments
                    </a>
                </div>
            </div>

            <div class="gp-tip-card" style="margin-top:20px;">
                <h3>Thank You</h3>
                <p style="font-size:0.86rem;color:#CBD5E1;line-height:1.55;">
                    Your feedback helps other patients make informed care decisions and helps doctors continuously improve their practice.
                </p>
            </div>
        </div>
    </section>
</div>
@endsection
