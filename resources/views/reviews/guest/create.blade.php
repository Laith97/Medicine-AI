@extends('layouts.public')

@section('title', 'Leave a Review - MedCura AI')

@section('content')
@php
    $hasDocImg = $appointment->doctor->profile_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($appointment->doctor->profile_image);
    $rawDocName = trim((string) $appointment->doctor->user->name);
    $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
@endphp

<div class="gp-page">
    <section class="gp-hero" aria-labelledby="leaveReviewHeading">
        <div class="gp-container-narrow">
            <a href="{{ route('appointments.guest.show', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}" class="gp-breadcrumb">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to Appointment
            </a>
            <div class="gp-hero-centered">
                <div class="gp-hero-badge">
                    <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                    Patient Feedback
                </div>
                <h1 id="leaveReviewHeading">
                    Leave a <span class="gp-gradient-text">review.</span>
                </h1>
                <p class="gp-hero-sub">
                    Share your experience with {{ $doctorName }} to help other patients make informed care choices.
                </p>
            </div>
        </div>
    </section>

    <section class="gp-section gp-section-soft">
        <div class="gp-container-sm" style="max-width:760px;">
            @if($errors->any() && !$errors->has('rating'))
                <div class="gp-alert gp-alert-error" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div>Please review the form below and try again.</div>
                </div>
            @endif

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
                        <span style="display:block;font-size:0.78rem;color:var(--lp-muted);margin-top:2px;">Appointment: {{ $appointment->appointment_date->format('M j, Y') }} &middot; #{{ $appointment->appointment_number }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('reviews.guest.store') }}">
                    @csrf
                    <input type="hidden" name="appointment_number" value="{{ $appointment->appointment_number }}">
                    <input type="hidden" name="guest_email" value="{{ $appointment->guest_email }}">

                    {{-- Star Rating --}}
                    <div class="gp-form-group">
                        <label class="gp-label">Overall rating <span class="req">*</span></label>
                        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                            <div class="gp-star-picker" id="rating-stars">
                                @for($i = 1; $i <= 5; $i++)
                                    <button type="button" class="gp-star-btn rating-star {{ (int) old('rating') >= $i ? 'is-on' : '' }}" data-rating="{{ $i }}" aria-label="Rate {{ $i }} out of 5 stars">
                                        <i class="fas fa-star"></i>
                                    </button>
                                @endfor
                            </div>
                            <span id="rating-text" style="font-size:0.88rem;font-weight:600;color:var(--lp-ink-2);"></span>
                        </div>
                        <input type="hidden" name="rating" id="rating-input" value="{{ old('rating') }}" required>
                        @error('rating')
                            <span class="gp-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Comment --}}
                    <div class="gp-form-group">
                        <label for="comment" class="gp-label">Your review <span class="opt">(optional)</span></label>
                        <textarea name="comment" id="comment" rows="5" class="gp-textarea @error('comment') is-invalid @enderror" placeholder="Share your experience with {{ $doctorName }}...">{{ old('comment') }}</textarea>
                        <span class="gp-help">Help other patients by sharing details about your visit.</span>
                        @error('comment')<span class="gp-error">{{ $message }}</span>@enderror
                    </div>

                    {{-- Reviewer Name --}}
                    <div class="gp-form-group">
                        <label for="guest_name" class="gp-label">Your name</label>
                        <input type="text" name="guest_name" id="guest_name" class="gp-input @error('guest_name') is-invalid @enderror" placeholder="Enter your name" value="{{ old('guest_name', $appointment->guest_name) }}">
                        <span class="gp-help">Displayed with your review unless you choose to remain anonymous.</span>
                        @error('guest_name')<span class="gp-error">{{ $message }}</span>@enderror
                    </div>

                    {{-- Anonymous --}}
                    <div style="margin-bottom:16px;">
                        <label class="gp-check">
                            <input type="checkbox" name="is_anonymous" value="1" {{ old('is_anonymous') ? 'checked' : '' }}>
                            <span>Post this review anonymously</span>
                        </label>
                        <span class="gp-help">Your name will not be displayed if you choose this option.</span>
                    </div>

                    {{-- Google Reviews Consent --}}
                    <div style="margin-bottom:24px;">
                        <label class="gp-check">
                            <input type="checkbox" name="consent_google_posting" value="1" {{ old('consent_google_posting') ? 'checked' : '' }}>
                            <span>I consent to having this review shared on Google Reviews to help other patients find quality care.</span>
                        </label>
                    </div>

                    <div style="display:flex;gap:12px;flex-wrap:wrap;">
                        <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg" style="flex:1;">
                            <i class="fas fa-paper-plane"></i>
                            Submit Review
                        </button>
                        <a href="{{ route('appointments.guest.show', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}"
                           class="gp-btn gp-btn-outline gp-btn-lg" style="flex:1;">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>

            {{-- Guidelines --}}
            <div class="gp-tip-card" style="margin-top:20px;">
                <h3>Review Guidelines</h3>
                <ul class="gp-tip-list">
                    <li><span class="ck">&#10003;</span> <span>Be honest and constructive in your feedback.</span></li>
                    <li><span class="ck">&#10003;</span> <span>Focus on your experience with the doctor and treatment.</span></li>
                    <li><span class="ck">&#10003;</span> <span>Avoid sharing sensitive personal medical details.</span></li>
                    <li><span class="ck">&#10003;</span> <span>Guest reviews require email verification before being published.</span></li>
                </ul>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var stars = document.querySelectorAll('.rating-star');
    var ratingInput = document.getElementById('rating-input');
    var ratingText = document.getElementById('rating-text');
    var anonymousCheckbox = document.querySelector('input[name="is_anonymous"]');
    var nameInput = document.getElementById('guest_name');

    var ratingLabels = {
        1: 'Poor',
        2: 'Fair',
        3: 'Good',
        4: 'Very Good',
        5: 'Excellent'
    };

    function paintStars(count) {
        stars.forEach(function (s, i) {
            s.classList.toggle('is-on', i < count);
        });
    }

    stars.forEach(function (star) {
        star.addEventListener('click', function () {
            var rating = parseInt(this.dataset.rating, 10);
            ratingInput.value = rating;
            ratingText.textContent = ratingLabels[rating] || '';
            paintStars(rating);
        });

        star.addEventListener('mouseenter', function () {
            paintStars(parseInt(this.dataset.rating, 10));
        });
    });

    var starsWrap = document.getElementById('rating-stars');
    if (starsWrap) {
        starsWrap.addEventListener('mouseleave', function () {
            paintStars(parseInt(ratingInput.value, 10) || 0);
        });
    }

    if (ratingInput && ratingInput.value) {
        ratingText.textContent = ratingLabels[parseInt(ratingInput.value, 10)] || '';
        paintStars(parseInt(ratingInput.value, 10) || 0);
    }

    if (anonymousCheckbox && nameInput) {
        function syncAnonymous() {
            if (anonymousCheckbox.checked) {
                nameInput.disabled = true;
                nameInput.style.background = '#F8FAFC';
            } else {
                nameInput.disabled = false;
                nameInput.style.background = '';
            }
        }
        anonymousCheckbox.addEventListener('change', syncAnonymous);
        syncAnonymous();
    }
});
</script>
@endpush
