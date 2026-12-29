@extends('layouts.public')

@section('title', 'Appointment Details - MedCura AI')

@section('content')
@php
    $statusClass = match($appointment->status) {
        'confirmed' => 'gp-pill-emerald',
        'pending' => 'gp-pill-amber',
        'cancelled' => 'gp-pill-rose',
        'completed' => 'gp-pill-cyan',
        default => 'gp-pill-slate',
    };
    $hasDocImg = $appointment->doctor->profile_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($appointment->doctor->profile_image);
    $rawDocName = trim((string) $appointment->doctor->user->name);
    $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
@endphp

<div class="gp-page">
    <section class="gp-hero" aria-labelledby="guestShowHeading">
        <div class="gp-container-narrow">
            <a href="{{ route('appointments.guest.lookup') }}" class="gp-breadcrumb">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Look Up Another Booking
            </a>

            <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;">
                <div>
                    <div class="gp-hero-badge">
                        <span class="gp-hero-badge-dot" aria-hidden="true"></span>
                        Appointment #{{ $appointment->appointment_number }}
                    </div>
                    <h1 id="guestShowHeading">
                        Appointment <span class="gp-gradient-text">details.</span>
                    </h1>
                    <p class="gp-hero-sub">
                        Review your scheduled visit with {{ $doctorName }}.
                    </p>
                </div>
                <span class="gp-pill {{ $statusClass }}" style="font-size:0.84rem;padding:7px 14px;">{{ ucfirst($appointment->status) }}</span>
            </div>
        </div>
    </section>

    <section class="gp-section gp-section-soft">
        <div class="gp-container-narrow">
            <div class="gp-split">
                {{-- Left Column: Details --}}
                <div style="display:flex;flex-direction:column;gap:20px;">
                    {{-- Doctor Info --}}
                    <div class="gp-card gp-card-pad">
                        <h2 class="gp-card-title" style="margin-bottom:14px;">Doctor Information</h2>
                        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                            <div class="gp-doc-avatar" style="width:64px;height:64px;transform:none;border-width:2px;box-shadow:0 4px 12px rgba(15,23,42,0.12);">
                                @if($hasDocImg)
                                    <img src="{{ asset('storage/' . $appointment->doctor->profile_image) }}" alt="{{ $appointment->doctor->user->name }}">
                                @else
                                    <i class="fas fa-user-md" style="font-size:1.3rem;"></i>
                                @endif
                            </div>
                            <div style="flex:1;min-width:180px;">
                                <strong style="display:block;font-family:var(--lp-font-display);font-size:1.08rem;color:var(--lp-ink);">{{ $doctorName }}</strong>
                                <span style="display:block;font-size:0.84rem;font-weight:600;color:var(--lp-rose-deep);margin-top:2px;">{{ $appointment->doctor->specialty->name ?? 'General Practice' }}</span>
                                @if($appointment->doctor->bio)
                                    <p style="font-size:0.84rem;color:var(--lp-muted);line-height:1.5;margin-top:6px;">{{ \Illuminate\Support\Str::limit($appointment->doctor->bio, 120) }}</p>
                                @endif
                            </div>
                            <a href="{{ route('doctors.show', $appointment->doctor) }}" class="gp-btn gp-btn-outline gp-btn-sm">View Profile</a>
                        </div>
                    </div>

                    {{-- Appointment Details --}}
                    <div class="gp-card gp-card-pad">
                        <h2 class="gp-card-title" style="margin-bottom:14px;">Schedule &amp; Visit Details</h2>
                        <div class="gp-detail-grid">
                            <div class="gp-detail-item">
                                <span class="lbl">Date</span>
                                <span class="val">{{ $appointment->appointment_date->format('l, F j, Y') }}</span>
                            </div>
                            <div class="gp-detail-item">
                                <span class="lbl">Time</span>
                                <span class="val">{{ $appointment->appointment_date->format('g:i A') }}@if($appointment->appointment_end) &ndash; {{ $appointment->appointment_end->format('g:i A') }}@endif</span>
                            </div>
                            <div class="gp-detail-item">
                                <span class="lbl">Visit Type</span>
                                <span class="val">{{ ucfirst(str_replace('_', ' ', $appointment->appointment_type)) }}</span>
                            </div>
                            <div class="gp-detail-item">
                                <span class="lbl">Status</span>
                                <span class="val"><span class="gp-pill {{ $statusClass }}">{{ ucfirst($appointment->status) }}</span></span>
                            </div>
                        </div>
                    </div>

                    {{-- Patient Info --}}
                    <div class="gp-card gp-card-pad">
                        <h2 class="gp-card-title" style="margin-bottom:14px;">Patient Information</h2>
                        <div class="gp-detail-grid">
                            <div class="gp-detail-item">
                                <span class="lbl">Name</span>
                                <span class="val">{{ $appointment->guest_name }}</span>
                            </div>
                            <div class="gp-detail-item">
                                <span class="lbl">Email</span>
                                <span class="val">{{ $appointment->guest_email }}</span>
                            </div>
                            <div class="gp-detail-item">
                                <span class="lbl">Phone</span>
                                <span class="val">{{ $appointment->guest_phone ?: '—' }}</span>
                            </div>
                            <div class="gp-detail-item">
                                <span class="lbl">Date of Birth</span>
                                <span class="val">{{ $appointment->guest_date_of_birth ? \Carbon\Carbon::parse($appointment->guest_date_of_birth)->format('F j, Y') : '—' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Visit Information --}}
                    <div class="gp-card gp-card-pad">
                        <h2 class="gp-card-title" style="margin-bottom:14px;">Visit Information</h2>
                        <div style="display:flex;flex-direction:column;gap:14px;">
                            <div class="gp-detail-item">
                                <span class="lbl">Reason for Visit</span>
                                <span class="val" style="font-weight:500;">{{ $appointment->reason ?: 'General consultation' }}</span>
                            </div>
                            @if($appointment->symptoms)
                                <div class="gp-detail-item">
                                    <span class="lbl">Symptoms</span>
                                    <span class="val" style="font-weight:500;">{{ $appointment->symptoms }}</span>
                                </div>
                            @endif
                            @if($appointment->patient_notes)
                                <div class="gp-detail-item">
                                    <span class="lbl">Additional Notes</span>
                                    <span class="val" style="font-weight:500;">{{ $appointment->patient_notes }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Right Sidebar --}}
                <aside style="display:flex;flex-direction:column;gap:18px;">
                    {{-- Actions Card --}}
                    <div class="gp-card gp-card-pad">
                        <h3 class="gp-card-title" style="margin-bottom:14px;">Actions</h3>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            @if($appointment->status === 'completed' && !$appointment->review)
                                <a href="{{ route('reviews.guest.create', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}"
                                   class="gp-btn gp-btn-emerald gp-btn-block">
                                    <i class="fas fa-star"></i> Leave Review
                                </a>
                            @elseif($appointment->review)
                                <a href="{{ route('reviews.guest.show', ['appointment' => $appointment->appointment_number, 'email' => $appointment->guest_email]) }}"
                                   class="gp-btn gp-btn-outline gp-btn-block">
                                    <i class="fas fa-star"></i> View Review
                                </a>
                            @endif

                            @if($appointment->canBeCancelled())
                                <form method="POST" action="{{ route('appointments.guest.cancel', $appointment->appointment_number) }}">
                                    @csrf
                                    <input type="hidden" name="email" value="{{ $appointment->guest_email }}">
                                    <button type="submit"
                                            class="gp-btn gp-btn-danger-soft gp-btn-block"
                                            onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                        <i class="fas fa-times"></i> Cancel Appointment
                                    </button>
                                </form>
                            @endif

                            @if(!($appointment->status === 'completed' && !$appointment->review) && !$appointment->review && !$appointment->canBeCancelled())
                                <p style="font-size:0.84rem;color:var(--lp-muted);">No actions available for this appointment status.</p>
                            @endif

                            <a href="{{ route('appointments.guest.lookup') }}" class="gp-btn gp-btn-outline gp-btn-sm gp-btn-block" style="margin-top:4px;">
                                Look Up Another Booking
                            </a>
                        </div>
                    </div>

                    {{-- Verification Required --}}
                    @if(!$appointment->is_verified)
                        <div class="gp-card gp-card-pad" style="border-color:#FDE68A;background:#FFFBEB;">
                            <h3 style="font-size:0.98rem;color:#92400E;margin-bottom:6px;">Verification Required</h3>
                            <p style="font-size:0.82rem;color:#92400E;line-height:1.5;margin-bottom:12px;">
                                Enter the verification token sent to your email to confirm this booking.
                            </p>
                            <form method="POST" action="{{ route('appointments.guest.verify', $appointment->appointment_number) }}">
                                @csrf
                                <input type="hidden" name="email" value="{{ $appointment->guest_email }}">
                                <div class="gp-form-group" style="margin-bottom:12px;">
                                    <input type="text"
                                           name="token"
                                           value="{{ old('token') }}"
                                           placeholder="Enter verification token"
                                           class="gp-input @error('token') is-invalid @enderror"
                                           style="background:#FFFFFF;">
                                    @error('token')
                                        <span class="gp-error">{{ $message }}</span>
                                    @enderror
                                </div>
                                <button type="submit" class="gp-btn gp-btn-rose gp-btn-sm gp-btn-block">Verify Appointment</button>
                            </form>
                        </div>
                    @endif

                    {{-- Important Information --}}
                    <div class="gp-tip-card">
                        <h3>Important Information</h3>
                        <ul class="gp-tip-list">
                            @if($appointment->appointment_type === 'in_person')
                                <li><span class="ck">&#10003;</span> <span>Please arrive 15 minutes early for check-in.</span></li>
                                <li><span class="ck">&#10003;</span> <span>Bring a valid photo ID.</span></li>
                            @elseif($appointment->appointment_type === 'video_call')
                                <li><span class="ck">&#10003;</span> <span>You'll receive a video consultation link via email.</span></li>
                                <li><span class="ck">&#10003;</span> <span>Test your camera and microphone beforehand.</span></li>
                            @else
                                <li><span class="ck">&#10003;</span> <span>The doctor will call you at the scheduled time.</span></li>
                                <li><span class="ck">&#10003;</span> <span>Ensure your phone is available and reachable.</span></li>
                            @endif
                            <li><span class="ck">&#10003;</span> <span>Contact the clinic if you need to reschedule.</span></li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</div>
@endsection
