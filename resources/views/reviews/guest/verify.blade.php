@extends('layouts.public')

@php
    $rawDocName = trim((string) ($review->doctor?->user?->name ?? 'your doctor'));
    $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
@endphp

@section('title', 'Verify Your Review - MedCura AI')

@section('content')
<div class="gp-page">
    <section class="gp-hero" aria-labelledby="verifyReviewHeading">
        <div class="gp-container-narrow">
            <div class="gp-hero-centered">
                <div class="gp-hero-badge">
                    <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                    Email Verification
                </div>
                <h1 id="verifyReviewHeading">
                    Verify your <span class="gp-gradient-text">review.</span>
                </h1>
                <p class="gp-hero-sub">
                    Confirm your email to publish your review for {{ $doctorName }}.
                </p>
            </div>
        </div>
    </section>

    <section class="gp-section gp-section-soft">
        <div class="gp-container-sm" style="max-width:620px;">
            <div class="gp-card gp-card-pad">
                @if(session('success'))
                    <div class="gp-alert gp-alert-success" role="status">
                        <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($review->is_approved || $review->is_verified)
                    <div class="gp-alert gp-alert-success" style="margin-bottom:20px;">
                        <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                        <span>This review is already verified and published.</span>
                    </div>
                    <a href="{{ route('doctors.show', $review->doctor_id) }}" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                        View Doctor Profile
                    </a>
                @else
                    {{-- Review Preview --}}
                    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:16px 18px;margin-bottom:20px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px;">
                            <span class="gp-label" style="margin-bottom:0;">Rating</span>
                            <span class="gp-stars" aria-label="Rated {{ $review->rating }} out of 5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="{{ $i <= (int) $review->rating ? 'fas' : 'far' }} fa-star {{ $i <= (int) $review->rating ? '' : 'star-off' }}"></i>
                                @endfor
                            </span>
                        </div>
                        @if($review->comment)
                            <p style="font-size:0.9rem;color:#334155;line-height:1.6;">&ldquo;{{ $review->comment }}&rdquo;</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('reviews.guest.verify.token', $review->id) }}">
                        @csrf
                        <input type="hidden" name="email" value="{{ old('email', request('email', $review->guest_email)) }}">

                        <div class="gp-form-group">
                            <label for="token" class="gp-label">Verification token <span class="req">*</span></label>
                            <input type="text"
                                   name="token"
                                   id="token"
                                   value="{{ old('token') }}"
                                   required
                                   class="gp-input @error('token') is-invalid @enderror"
                                   placeholder="Enter the verification token from your email">
                            @error('token')
                                <span class="gp-error">{{ $message }}</span>
                            @enderror
                            @error('email')
                                <span class="gp-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                            <i class="fas fa-check"></i>
                            Verify &amp; Publish Review
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
