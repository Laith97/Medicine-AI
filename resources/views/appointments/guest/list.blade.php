@extends('layouts.public')

@section('title', 'Your Appointments - MedCura AI')

@section('content')
<div class="gp-page">
    <section class="gp-hero" aria-labelledby="guestListHeading">
        <div class="gp-container-narrow">
            <a href="{{ route('appointments.guest.lookup') }}" class="gp-breadcrumb">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to Lookup
            </a>
            <div class="gp-hero-centered">
                <div class="gp-hero-badge">
                    <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                    Your Bookings
                </div>
                <h1 id="guestListHeading">
                    Your <span class="gp-gradient-text">appointments.</span>
                </h1>
                <p class="gp-hero-sub">
                    Manage your upcoming visits, verify bookings, and share feedback after completed appointments.
                </p>
            </div>
        </div>
    </section>

    <section class="gp-section gp-section-soft">
        <div class="gp-container-narrow">
            @if($appointments->count() > 0)
                <div style="display:flex;flex-direction:column;gap:18px;">
                    @foreach($appointments as $appointment)
                        @php
                            $statusClass = match($appointment->status) {
                                'confirmed' => 'gp-pill-emerald',
                                'pending' => 'gp-pill-amber',
                                'cancelled' => 'gp-pill-rose',
                                'completed' => 'gp-pill-cyan',
                                default => 'gp-pill-slate',
                            };
                            $rawDocName = trim((string) $appointment->doctor->user->name);
                            $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
                        @endphp
                        <article class="gp-card gp-card-pad">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-bottom:14px;margin-bottom:16px;border-bottom:1px solid var(--lp-border-light);">
                                <div style="display:flex;align-items:center;gap:12px;">
                                    <div class="gp-doc-avatar" style="width:48px;height:48px;transform:none;border-width:2px;box-shadow:0 2px 8px rgba(15,23,42,0.1);">
                                        @if($appointment->doctor->profile_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($appointment->doctor->profile_image))
                                            <img src="{{ asset('storage/' . $appointment->doctor->profile_image) }}" alt="{{ $appointment->doctor->user->name }}">
                                        @else
                                            <i class="fas fa-user-md"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <strong style="display:block;font-family:var(--lp-font-display);font-size:1rem;color:var(--lp-ink);">{{ $doctorName }}</strong>
                                        <span style="font-size:0.82rem;color:var(--lp-rose-deep);font-weight:600;">{{ $appointment->doctor->specialty->name ?? 'General Practice' }}</span>
                                    </div>
                                </div>
                                <span class="gp-pill {{ $statusClass }}">{{ ucfirst($appointment->status) }}</span>
                            </div>

                            <div class="gp-detail-grid" style="margin-bottom:16px;">
                                <div class="gp-detail-item">
                                    <span class="lbl">Appointment #</span>
                                    <span class="val">#{{ $appointment->appointment_number }}</span>
                                </div>
                                <div class="gp-detail-item">
                                    <span class="lbl">Date &amp; Time</span>
                                    <span class="val">{{ $appointment->appointment_date->format('M j, Y') }} &middot; {{ $appointment->appointment_date->format('g:i A') }}</span>
                                </div>
                                <div class="gp-detail-item">
                                    <span class="lbl">Visit Type</span>
                                    <span class="val">{{ ucfirst(str_replace('_', ' ', $appointment->appointment_type)) }}</span>
                                </div>
                                <div class="gp-detail-item">
                                    <span class="lbl">Reason for Visit</span>
                                    <span class="val">{{ $appointment->reason ?: 'General consultation' }}</span>
                                </div>
                            </div>

                            <div style="display:flex;flex-wrap:wrap;gap:10px;padding-top:14px;border-top:1px solid var(--lp-border-light);">
                                <a href="{{ route('appointments.guest.show', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}"
                                   class="gp-btn gp-btn-dark gp-btn-sm">
                                    <i class="fas fa-eye"></i> View Details
                                </a>

                                @if($appointment->status === 'completed' && !$appointment->review)
                                    <a href="{{ route('reviews.guest.create', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}"
                                       class="gp-btn gp-btn-emerald gp-btn-sm">
                                        <i class="fas fa-star"></i> Leave Review
                                    </a>
                                @elseif($appointment->review)
                                    <a href="{{ route('reviews.guest.show', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}"
                                       class="gp-btn gp-btn-outline gp-btn-sm">
                                        <i class="fas fa-star"></i> View Review
                                    </a>
                                @endif

                                @if($appointment->canBeCancelled())
                                    <form method="POST" action="{{ route('appointments.guest.cancel', $appointment->appointment_number) }}" style="margin:0;">
                                        @csrf
                                        <input type="hidden" name="email" value="{{ $appointment->guest_email }}">
                                        <button type="submit"
                                                class="gp-btn gp-btn-danger-soft gp-btn-sm"
                                                onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="gp-empty-state">
                    <div class="gp-empty-icon"><i class="fas fa-calendar-times"></i></div>
                    <h3>No appointments found</h3>
                    <p>We couldn't find any guest bookings for that email address.</p>
                    <a href="{{ route('doctors.index') }}" class="gp-btn gp-btn-rose">
                        <i class="fas fa-user-md"></i> Find a Doctor
                    </a>
                </div>
            @endif

            <div style="text-align:center;margin-top:28px;">
                <a href="{{ route('appointments.guest.lookup') }}" style="font-size:0.88rem;font-weight:600;color:var(--lp-rose-deep);">
                    &larr; Search with a different email
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
