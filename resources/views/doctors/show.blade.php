@extends('layouts.public')

@php
    $rawDocName = trim((string) $doctor->user->name);
    $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
@endphp

@section('title', $doctorName . ' - Doctor Profile')

@section('content')
@php
    $hasImg = $doctor->profile_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($doctor->profile_image);
    $avgRating = (float) ($doctor->average_rating ?? 0);
    $reviewCount = (int) ($doctor->total_reviews ?? 0);
    $languages = $doctor->languages ?: ['English'];
    $daysOfWeek = [
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
        'saturday' => 'Saturday',
        'sunday' => 'Sunday',
    ];
    $groupedSlots = $doctor->availabilitySlots->groupBy('day_of_week');
@endphp

<div class="gp-page">
    {{-- ==================== DARK PROFILE HERO ==================== --}}
    <section class="gp-hero" aria-labelledby="doctorProfileHeading">
        <div class="gp-container">
            <a href="{{ route('doctors.index') }}" class="gp-breadcrumb">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to Find a Doctor
            </a>

            <div class="gp-profile-hero">
                <div class="gp-profile-avatar">
                    @if($hasImg)
                        <img src="{{ asset('storage/' . $doctor->profile_image) }}"
                             alt="{{ $doctor->user->name }}"
                             onerror="this.style.display='none'">
                    @else
                        <i class="fas fa-user-md"></i>
                    @endif
                </div>

                <div class="gp-profile-meta">
                    <div style="margin-bottom:10px;">
                        <span class="gp-pill gp-pill-dark">
                            <i class="fas fa-stethoscope" style="color:#7DD3FC;"></i>
                            {{ $doctor->specialty->name ?? 'General Practice' }}
                        </span>
                        @if($doctor->is_verified)
                            <span class="gp-pill" style="background:rgba(52,211,153,0.16);color:#6EE7B7;border:1px solid rgba(52,211,153,0.34);margin-left:6px;">
                                <i class="fas fa-check-circle"></i> Verified Doctor
                            </span>
                        @endif
                    </div>

                    <h1 id="doctorProfileHeading">{{ $doctorName }}</h1>

                    <div class="gp-profile-tags">
                        <span class="gp-stars" aria-label="Rated {{ number_format($avgRating, 1) }} out of 5 stars">
                            @for($i = 1; $i <= 5; $i++)
                                @if($i <= floor($avgRating))
                                    <i class="fas fa-star"></i>
                                @elseif($i - 0.5 <= $avgRating)
                                    <i class="fas fa-star-half-alt"></i>
                                @else
                                    <i class="far fa-star" style="color:#475569;"></i>
                                @endif
                            @endfor
                        </span>
                        <span style="color:#E2E8F0;font-weight:600;">{{ number_format($avgRating, 1) }}</span>
                        <span>&middot;</span>
                        <span>{{ $reviewCount }} {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}</span>
                        @if($doctor->city || $doctor->state)
                            <span>&middot;</span>
                            <span><i class="fas fa-map-marker-alt" style="color:#94A3B8;margin-right:4px;"></i>{{ trim(($doctor->city ?? '') . ', ' . ($doctor->state ?? ''), ', ') }}</span>
                        @endif
                    </div>
                </div>

                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="{{ route('appointments.create', $doctor) }}" class="lp-btn-rose lp-btn-lg">
                        <i class="fas fa-calendar-plus"></i>
                        Book appointment
                    </a>
                    <a href="#reviews" class="lp-btn-glass lp-btn-lg">Read reviews</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== PROFILE CONTENT ==================== --}}
    <section class="gp-section gp-section-soft">
        <div class="gp-container">
            <div class="gp-split">
                {{-- Left Column --}}
                <div>
                    {{-- Quick Stats --}}
                    <div class="gp-stat-cards">
                        <div class="gp-stat-card">
                            <span class="gp-stat-icon blue"><i class="fas fa-clock"></i></span>
                            <strong>{{ $doctor->appointment_duration ?? 30 }} min</strong>
                            <span>Appointment Duration</span>
                        </div>
                        <div class="gp-stat-card">
                            <span class="gp-stat-icon emerald"><i class="fas fa-calendar-check"></i></span>
                            <strong>{{ count($availableSlots) }}</strong>
                            <span>Available Days</span>
                        </div>
                        <div class="gp-stat-card">
                            <span class="gp-stat-icon cyan"><i class="fas fa-language"></i></span>
                            <strong>{{ count($languages) }}</strong>
                            <span>Languages</span>
                        </div>
                    </div>

                    {{-- About --}}
                    <div class="gp-card gp-card-pad" style="margin-bottom:22px;">
                        <div class="gp-card-head" style="margin-bottom:12px;">
                            <h2 class="gp-card-title">About {{ $doctorName }}</h2>
                            <span class="gp-pill gp-pill-rose">{{ $doctor->specialty->name ?? 'Clinical Care' }}</span>
                        </div>
                        <p style="font-size:0.93rem;color:#334155;line-height:1.7;margin-bottom:18px;">
                            {{ $doctor->bio ?: 'Dedicated healthcare professional committed to evidence-based, compassionate patient care.' }}
                        </p>

                        <h3 style="font-size:0.72rem;font-weight:700;letter-spacing:0.09em;text-transform:uppercase;color:var(--lp-muted);margin-bottom:10px;font-family:var(--lp-font-body);">Languages Spoken</h3>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            @foreach($languages as $language)
                                <span class="gp-pill gp-pill-cyan">{{ $language }}</span>
                            @endforeach
                        </div>
                    </div>

                    {{-- Contact Information --}}
                    <div class="gp-card gp-card-pad" style="margin-bottom:22px;">
                        <h2 class="gp-card-title" style="margin-bottom:12px;">Contact &amp; Location</h2>
                        <div>
                            @if($doctor->phone)
                                <div class="gp-contact-row">
                                    <span class="gp-contact-icon"><i class="fas fa-phone"></i></span>
                                    <div>
                                        <span style="display:block;font-size:0.75rem;color:var(--lp-muted);">Clinic Phone</span>
                                        <strong>{{ $doctor->phone }}</strong>
                                    </div>
                                </div>
                            @endif
                            <div class="gp-contact-row">
                                <span class="gp-contact-icon"><i class="fas fa-envelope"></i></span>
                                <div>
                                    <span style="display:block;font-size:0.75rem;color:var(--lp-muted);">Email</span>
                                    <strong>{{ $doctor->user->email }}</strong>
                                </div>
                            </div>
                            <div class="gp-contact-row">
                                <span class="gp-contact-icon"><i class="fas fa-map-marker-alt"></i></span>
                                <div>
                                    <span style="display:block;font-size:0.75rem;color:var(--lp-muted);">Address</span>
                                    <strong>{{ $doctor->full_address ?: 'Telehealth & Online Consultations Available' }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Weekly Schedule --}}
                    <div class="gp-card gp-card-pad" style="margin-bottom:22px;">
                        <div class="gp-card-head" style="margin-bottom:14px;">
                            <h2 class="gp-card-title">Weekly Availability</h2>
                            <span class="gp-pill gp-pill-slate">Practice Hours</span>
                        </div>
                        <div class="gp-grid gp-grid-2" style="gap:12px;">
                            @foreach($daysOfWeek as $day => $dayName)
                                <div class="gp-day-card" style="{{ $groupedSlots->has($day) ? '' : 'border-left-color:#CBD5E1;opacity:0.82;' }}">
                                    <div class="gp-day-head">
                                        <strong>{{ $dayName }}</strong>
                                        @if($groupedSlots->has($day))
                                            <span class="gp-pill gp-pill-emerald">{{ $groupedSlots[$day]->count() }} {{ \Illuminate\Support\Str::plural('window', $groupedSlots[$day]->count()) }}</span>
                                        @else
                                            <span class="gp-pill gp-pill-slate">Closed</span>
                                        @endif
                                    </div>
                                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                        @if($groupedSlots->has($day))
                                            @foreach($groupedSlots[$day] as $timeSlot)
                                                <span class="gp-slot-chip">
                                                    {{ date('g:i A', strtotime($timeSlot->start_time)) }} &ndash; {{ date('g:i A', strtotime($timeSlot->end_time)) }}
                                                </span>
                                            @endforeach
                                        @else
                                            <span style="font-size:0.8rem;color:var(--lp-muted);">Unavailable</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Reviews Section --}}
                    <div class="gp-card gp-card-pad" id="reviews">
                        <div class="gp-card-head" style="margin-bottom:16px;">
                            <h2 class="gp-card-title">Patient Reviews ({{ $doctor->approvedReviews->count() }})</h2>
                            <a href="{{ route('doctors.reviews', $doctor) }}" class="gp-btn gp-btn-outline gp-btn-sm">
                                View All Reviews
                            </a>
                        </div>

                        @if($doctor->approvedReviews->count() > 0)
                            @foreach($doctor->approvedReviews->take(3) as $review)
                                <div class="gp-review-card">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px;">
                                        <span class="gp-stars" aria-label="Rated {{ $review->rating }} out of 5 stars">
                                            @for($i = 1; $i <= 5; $i++)
                                                @if($i <= $review->rating)
                                                    <i class="fas fa-star"></i>
                                                @else
                                                    <i class="far fa-star star-off"></i>
                                                @endif
                                            @endfor
                                        </span>
                                        <span style="font-size:0.77rem;color:var(--lp-muted);">{{ $review->created_at->diffForHumans() }}</span>
                                    </div>
                                    @if($review->comment)
                                        <p style="font-size:0.9rem;color:#334155;line-height:1.6;margin-bottom:8px;">{{ $review->comment }}</p>
                                    @endif
                                    <span style="font-size:0.8rem;font-weight:600;color:var(--lp-muted);">
                                        &mdash; {{ $review->is_anonymous ? 'Anonymous Patient' : ($review->patient->name ?? 'Verified Patient') }}
                                    </span>
                                </div>
                            @endforeach
                        @else
                            <div class="gp-empty-state" style="padding:30px 18px;box-shadow:none;">
                                <div class="gp-empty-icon"><i class="fas fa-comments"></i></div>
                                <h3>No reviews yet</h3>
                                <p>Completed patients can share their experience after their visit.</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Right Sticky Booking Sidebar --}}
                <aside class="gp-sticky" style="display:flex;flex-direction:column;gap:20px;">
                    <div class="gp-card gp-card-pad">
                        <div class="gp-card-head" style="margin-bottom:12px;">
                            <h3 class="gp-card-title">Book an Appointment</h3>
                            <span class="gp-pill gp-pill-rose">Online</span>
                        </div>

                        @auth
                            @if(count($availableSlots) > 0)
                                <p style="font-size:0.84rem;color:var(--lp-muted);margin-bottom:14px;">Next available time slots:</p>
                                <div style="max-height:290px;overflow-y:auto;padding-right:2px;margin-bottom:16px;">
                                    @foreach(array_slice($availableSlots, 0, 5, true) as $date => $slots)
                                        <div class="gp-booking-slot-date">
                                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
                                                <strong style="font-size:0.86rem;color:var(--lp-ink);">
                                                    {{ \Carbon\Carbon::parse($date)->format('M j, Y') }}
                                                </strong>
                                                <span style="font-size:0.76rem;color:var(--lp-muted);">{{ \Carbon\Carbon::parse($date)->format('D') }}</span>
                                            </div>
                                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                                @foreach($slots->take(6) as $timeSlot)
                                                    <span class="gp-slot-chip">{{ \Carbon\Carbon::parse($timeSlot['start_time'])->format('g:i A') }}</span>
                                                @endforeach
                                                @if($slots->count() > 6)
                                                    <span style="font-size:0.76rem;color:var(--lp-muted);align-self:center;">+{{ $slots->count() - 6 }} more</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <a href="{{ route('appointments.create', $doctor) }}" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block">
                                    <i class="fas fa-calendar-plus"></i> Schedule Appointment
                                </a>
                            @else
                                <div class="gp-empty-state" style="padding:24px 14px;box-shadow:none;border:none;background:#F8FAFC;">
                                    <div class="gp-empty-icon"><i class="fas fa-calendar-times"></i></div>
                                    <h3>No open slots right now</h3>
                                    <p>Check back soon or contact the clinic directly to request a time.</p>
                                    <a href="{{ route('appointments.create', $doctor) }}" class="gp-btn gp-btn-outline gp-btn-sm">Open booking calendar</a>
                                </div>
                            @endif
                        @else
                            <div style="padding:4px 0 8px;">
                                <p style="font-size:0.87rem;color:var(--lp-muted);line-height:1.55;margin-bottom:14px;">
                                    You can book directly as a guest with just your basic details &mdash; no account required. Or sign in to manage visits in your patient portal.
                                </p>
                                <a href="{{ route('appointments.create', $doctor) }}" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block" style="margin-bottom:10px;">
                                    <i class="fas fa-calendar-plus"></i> Book as Guest
                                </a>
                                <a href="{{ route('login') }}" class="gp-btn gp-btn-outline gp-btn-block" style="margin-bottom:8px;">
                                    <i class="fas fa-sign-in-alt"></i> Sign in to book
                                </a>
                                <div style="text-align:center;font-size:0.8rem;color:var(--lp-muted);margin-top:8px;">
                                    New patient? <a href="{{ route('patient.register') }}" style="color:var(--lp-rose-deep);font-weight:600;">Create an account</a>
                                </div>
                            </div>
                        @endauth
                    </div>

                    {{-- Quick Actions --}}
                    <div class="gp-card gp-card-pad">
                        <h4 style="font-size:0.74rem;font-weight:700;letter-spacing:0.09em;text-transform:uppercase;color:var(--lp-muted);margin-bottom:12px;font-family:var(--lp-font-body);">Quick Actions</h4>
                        <div>
                            <a href="{{ route('doctors.reviews', $doctor) }}" class="gp-quick-action">
                                <i class="fas fa-star" style="color:#F59E0B;"></i>
                                <span>Read All Reviews</span>
                            </a>
                            <a href="mailto:{{ $doctor->user->email }}" class="gp-quick-action">
                                <i class="fas fa-envelope" style="color:var(--lp-cyan);"></i>
                                <span>Send Email</span>
                            </a>
                            @if($doctor->phone)
                                <a href="tel:{{ $doctor->phone }}" class="gp-quick-action">
                                    <i class="fas fa-phone" style="color:var(--lp-emerald-deep);"></i>
                                    <span>Call Office</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</div>
@endsection
