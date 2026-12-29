@extends('layouts.public')

@php
    $rawDocName = trim((string) $doctor->user->name);
    $doctorName = \Illuminate\Support\Str::startsWith(strtolower($rawDocName), ['dr.', 'dr ']) ? $rawDocName : 'Dr. ' . $rawDocName;
@endphp

@section('title', 'Book Appointment with ' . $doctorName)

@section('content')
@php
    $hasImg = $doctor->profile_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($doctor->profile_image);
    $enabledTypes = $doctor->getEnabledAppointmentTypes();
    $firstType = !empty($enabledTypes) ? reset($enabledTypes) : null;
    $appointmentTypes = [
        'in_person' => [
            'icon' => 'fas fa-hospital',
            'title' => 'In-Person Visit',
            'description' => 'Visit the clinic',
        ],
        'video_call' => [
            'icon' => 'fas fa-video',
            'title' => 'Video Call',
            'description' => 'Online consultation',
        ],
        'phone_call' => [
            'icon' => 'fas fa-phone',
            'title' => 'Phone Call',
            'description' => 'Voice consultation',
        ],
    ];
    try {
        $insuranceProviders = \App\Models\InsuranceProvider::all();
    } catch (\Throwable $e) {
        $insuranceProviders = collect();
    }
@endphp

<div class="gp-page">
    {{-- ==================== DARK BOOKING HERO ==================== --}}
    <section class="gp-hero" style="padding-bottom:54px;" aria-labelledby="bookingHeroHeading">
        <div class="gp-container">
            <a href="{{ route('doctors.show', $doctor) }}" class="gp-breadcrumb">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to {{ $doctorName }}'s profile
            </a>

            <div class="gp-profile-hero">
                <div class="gp-profile-avatar" style="width:86px;height:86px;font-size:1.9rem;">
                    @if($hasImg)
                        <img src="{{ asset('storage/' . $doctor->profile_image) }}"
                             alt="{{ $doctor->user->name }}"
                             onerror="this.style.display='none'">
                    @else
                        <i class="fas fa-user-md"></i>
                    @endif
                </div>

                <div class="gp-profile-meta">
                    <span class="gp-pill gp-pill-dark" style="margin-bottom:10px;">
                        <i class="fas fa-stethoscope" style="color:#7DD3FC;"></i>
                        {{ $doctor->specialty->name ?? 'General Practice' }}
                    </span>
                    <h1 id="bookingHeroHeading">Book an appointment <span class="gp-gradient-text">with {{ $doctorName }}</span></h1>
                    <div class="gp-profile-tags">
                        <span><i class="far fa-clock" style="margin-right:4px;"></i>{{ $doctor->appointment_duration ?? 30 }} min consultation</span>
                        <span>&middot;</span>
                        <span>Secure booking &middot; Email confirmation</span>
                    </div>
                </div>
            </div>

            <div class="gp-stepper" aria-label="Booking steps">
                <span class="gp-step-item is-active"><span class="gp-step-num">1</span> Your Details</span>
                <span class="gp-step-item is-active"><span class="gp-step-num">2</span> Date &amp; Time</span>
                <span class="gp-step-item is-active"><span class="gp-step-num">3</span> Confirm</span>
            </div>
        </div>
    </section>

    {{-- ==================== BOOKING FORM ==================== --}}
    <section class="gp-section gp-section-soft" style="padding-top:40px;">
        <div class="gp-container">
            <form method="POST" action="{{ route('appointments.store') }}" id="appointmentForm">
                @csrf
                <input type="hidden" name="doctor_id" value="{{ $doctor->id }}">
                @guest
                    <input type="hidden" name="booking_type" id="bookingType" value="guest">
                @endguest

                <div class="gp-split">
                    {{-- Left Column: Form Steps --}}
                    <div>
                        @guest
                            {{-- Booking Method Selector --}}
                            <div class="gp-card gp-card-pad" style="margin-bottom:22px;">
                                <div class="gp-card-head" style="margin-bottom:14px;">
                                    <h2 class="gp-card-title">Choose booking method</h2>
                                    <span class="gp-pill gp-pill-rose">Guest Friendly</span>
                                </div>
                                <div class="gp-grid gp-grid-2">
                                    <div class="gp-booking-option" data-type="guest" role="button" tabindex="0">
                                        <div style="display:flex;align-items:flex-start;gap:12px;">
                                            <span class="opt-icon blue" aria-hidden="true"><i class="fas fa-bolt"></i></span>
                                            <div>
                                                <h3>Book as Guest</h3>
                                                <p>Quick booking without creating an account. Ideal for one-time visits.</p>
                                                <span style="display:inline-flex;align-items:center;gap:5px;font-size:0.78rem;font-weight:600;color:var(--lp-emerald-deep);margin-top:8px;">
                                                    <i class="fas fa-check-circle"></i> No registration required
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="gp-booking-option" data-type="register" role="button" tabindex="0">
                                        <div style="display:flex;align-items:flex-start;gap:12px;">
                                            <span class="opt-icon emerald" aria-hidden="true"><i class="fas fa-user-plus"></i></span>
                                            <div>
                                                <h3>Create Account &amp; Book</h3>
                                                <p>Get a personal portal to manage appointments and health history.</p>
                                                <span style="display:inline-flex;align-items:center;gap:5px;font-size:0.78rem;font-weight:600;color:var(--lp-emerald-deep);margin-top:8px;">
                                                    <i class="fas fa-check-circle"></i> Full appointment history
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <p style="margin-top:14px;font-size:0.84rem;color:var(--lp-muted);text-align:center;">
                                    Already have an account?
                                    <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" style="color:var(--lp-rose-deep);font-weight:600;">Sign in here</a>
                                </p>
                            </div>

                            {{-- Guest Information --}}
                            <div class="gp-card gp-card-pad" id="guestInfo" style="margin-bottom:22px;">
                                <div class="gp-card-head" style="margin-bottom:16px;">
                                    <h2 class="gp-card-title">Your information</h2>
                                    <span class="gp-pill gp-pill-slate">Required fields marked *</span>
                                </div>

                                <div class="gp-form-row">
                                    <div class="gp-form-group">
                                        <label for="guest_name" class="gp-label">Full name <span class="req">*</span></label>
                                        <input type="text" name="guest_name" id="guest_name" required class="gp-input @error('guest_name') is-invalid @enderror" placeholder="Enter your full name" value="{{ old('guest_name') }}">
                                        @error('guest_name')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="gp-form-group">
                                        <label for="guest_email" class="gp-label">Email address <span class="req">*</span></label>
                                        <input type="email" name="guest_email" id="guest_email" required class="gp-input @error('guest_email') is-invalid @enderror" placeholder="you@example.com" value="{{ old('guest_email') }}">
                                        @error('guest_email')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="gp-form-row">
                                    <div class="gp-form-group">
                                        <label for="guest_phone" class="gp-label">Phone number <span class="req">*</span></label>
                                        <input type="tel" name="guest_phone" id="guest_phone" required class="gp-input @error('guest_phone') is-invalid @enderror" placeholder="+1 234 567 890" value="{{ old('guest_phone') }}">
                                        @error('guest_phone')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="gp-form-group">
                                        <label for="guest_date_of_birth" class="gp-label">Date of birth <span class="req">*</span></label>
                                        <input type="date" name="guest_date_of_birth" id="guest_date_of_birth" required max="{{ date('Y-m-d') }}" class="gp-input @error('guest_date_of_birth') is-invalid @enderror" value="{{ old('guest_date_of_birth') }}">
                                        @error('guest_date_of_birth')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="gp-form-row" style="margin-bottom:0;">
                                    <div class="gp-form-group" style="margin-bottom:0;">
                                        <label for="guest_gender" class="gp-label">Gender <span class="req">*</span></label>
                                        <select name="guest_gender" id="guest_gender" required class="gp-select @error('guest_gender') is-invalid @enderror">
                                            <option value="">Select gender</option>
                                            <option value="male" {{ old('guest_gender') == 'male' ? 'selected' : '' }}>Male</option>
                                            <option value="female" {{ old('guest_gender') == 'female' ? 'selected' : '' }}>Female</option>
                                            <option value="other" {{ old('guest_gender') == 'other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                        @error('guest_gender')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="gp-form-group" style="margin-bottom:0;">
                                        <label for="guest_address" class="gp-label">Address <span class="opt">(optional)</span></label>
                                        <input type="text" name="guest_address" id="guest_address" class="gp-input @error('guest_address') is-invalid @enderror" placeholder="Enter your address" value="{{ old('guest_address') }}">
                                        @error('guest_address')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Insurance Information (Optional) --}}
                            <div class="gp-card gp-card-pad" id="insuranceInfo" style="margin-bottom:22px;">
                                <div class="gp-card-head" style="margin-bottom:14px;">
                                    <h2 class="gp-card-title">Insurance information <span style="font-weight:400;color:var(--lp-muted);font-size:0.88rem;">(optional)</span></h2>
                                    <span class="gp-pill gp-pill-cyan">Optional</span>
                                </div>

                                <div class="gp-alert gp-alert-info" style="margin-bottom:18px;">
                                    <i class="fas fa-info-circle" style="margin-top:2px;"></i>
                                    <span>Providing insurance helps verify eligibility and may reduce out-of-pocket costs.</span>
                                </div>

                                <div class="gp-form-row">
                                    <div class="gp-form-group">
                                        <label for="insurance_provider" class="gp-label">Insurance provider</label>
                                        <select name="insurance_provider_id" id="insurance_provider" class="gp-select @error('insurance_provider_id') is-invalid @enderror">
                                            <option value="">Select insurance provider</option>
                                            @foreach($insuranceProviders as $provider)
                                                <option value="{{ $provider->id }}" {{ old('insurance_provider_id') == $provider->id ? 'selected' : '' }}>{{ $provider->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('insurance_provider_id')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="gp-form-group">
                                        <label for="policy_number" class="gp-label">Policy / Member ID</label>
                                        <input type="text" name="policy_number" id="policy_number" class="gp-input @error('policy_number') is-invalid @enderror" placeholder="Enter policy or member ID" value="{{ old('policy_number') }}">
                                        @error('policy_number')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="gp-form-row">
                                    <div class="gp-form-group">
                                        <label for="group_number" class="gp-label">Group number <span class="opt">(optional)</span></label>
                                        <input type="text" name="group_number" id="group_number" class="gp-input @error('group_number') is-invalid @enderror" placeholder="Enter group number" value="{{ old('group_number') }}">
                                        @error('group_number')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="gp-form-group">
                                        <label for="subscriber_id" class="gp-label">Subscriber ID <span class="opt">(optional)</span></label>
                                        <input type="text" name="subscriber_id" id="subscriber_id" class="gp-input @error('subscriber_id') is-invalid @enderror" placeholder="Enter subscriber ID" value="{{ old('subscriber_id') }}">
                                        @error('subscriber_id')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>

                                <div class="gp-form-row" style="margin-bottom:0;">
                                    <div class="gp-form-group" style="margin-bottom:0;">
                                        <label for="relationship_to_subscriber" class="gp-label">Relationship to subscriber</label>
                                        <select name="relationship_to_subscriber" id="relationship_to_subscriber" class="gp-select @error('relationship_to_subscriber') is-invalid @enderror">
                                            <option value="">Select relationship</option>
                                            <option value="self" {{ old('relationship_to_subscriber') == 'self' ? 'selected' : '' }}>Self</option>
                                            <option value="spouse" {{ old('relationship_to_subscriber') == 'spouse' ? 'selected' : '' }}>Spouse</option>
                                            <option value="child" {{ old('relationship_to_subscriber') == 'child' ? 'selected' : '' }}>Child</option>
                                            <option value="parent" {{ old('relationship_to_subscriber') == 'parent' ? 'selected' : '' }}>Parent</option>
                                            <option value="other" {{ old('relationship_to_subscriber') == 'other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                        @error('relationship_to_subscriber')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="gp-form-group" style="margin-bottom:0;">
                                        <label for="effective_date" class="gp-label">Effective date <span class="opt">(optional)</span></label>
                                        <input type="date" name="effective_date" id="effective_date" class="gp-input @error('effective_date') is-invalid @enderror" value="{{ old('effective_date') }}">
                                        @error('effective_date')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Registration Form (Hidden by default) --}}
                            <div class="gp-card gp-card-pad" id="registrationInfo" style="display:none;margin-bottom:22px;">
                                <div class="gp-card-head" style="margin-bottom:14px;">
                                    <h2 class="gp-card-title">Create your patient account</h2>
                                    <span class="gp-pill gp-pill-emerald">Fast Signup</span>
                                </div>
                                <div class="gp-form-row">
                                    <div class="gp-form-group">
                                        <label for="reg_name" class="gp-label">Full name <span class="req">*</span></label>
                                        <input type="text" name="reg_name" id="reg_name" class="gp-input @error('reg_name') is-invalid @enderror" placeholder="Enter your full name">
                                        @error('reg_name')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="gp-form-group">
                                        <label for="reg_email" class="gp-label">Email address <span class="req">*</span></label>
                                        <input type="email" name="reg_email" id="reg_email" class="gp-input @error('reg_email') is-invalid @enderror" placeholder="Enter your email">
                                        @error('reg_email')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                                <div class="gp-form-row" style="margin-bottom:0;">
                                    <div class="gp-form-group" style="margin-bottom:0;">
                                        <label for="reg_password" class="gp-label">Password <span class="req">*</span></label>
                                        <input type="password" name="reg_password" id="reg_password" class="gp-input @error('reg_password') is-invalid @enderror" placeholder="Create a strong password">
                                        @error('reg_password')<span class="gp-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="gp-form-group" style="margin-bottom:0;">
                                        <label for="reg_password_confirmation" class="gp-label">Confirm password <span class="req">*</span></label>
                                        <input type="password" name="reg_password_confirmation" id="reg_password_confirmation" class="gp-input" placeholder="Confirm your password">
                                    </div>
                                </div>
                            </div>
                        @endguest

                        {{-- Date & Time Selection --}}
                        <div class="gp-card gp-card-pad" style="margin-bottom:22px;">
                            <div class="gp-card-head" style="margin-bottom:14px;">
                                <h2 class="gp-card-title">Select date &amp; time</h2>
                                <span class="gp-pill gp-pill-cyan">Live Availability</span>
                            </div>

                            <div class="gp-form-group">
                                <label class="gp-label">Choose an available date</label>
                                @forelse($availableSlots as $date => $slots)
                                    <div class="gp-date-option" data-date="{{ $date }}" role="button" tabindex="0">
                                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
                                            <div>
                                                <strong style="display:block;font-size:0.93rem;color:var(--lp-ink);">{{ \Carbon\Carbon::parse($date)->format('M j, Y') }}</strong>
                                                <span style="font-size:0.8rem;color:var(--lp-muted);">{{ \Carbon\Carbon::parse($date)->format('l') }}</span>
                                            </div>
                                            <span class="gp-pill gp-pill-emerald">{{ $slots->count() }} {{ \Illuminate\Support\Str::plural('slot', $slots->count()) }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="gp-empty-state" style="padding:28px 18px;box-shadow:none;">
                                        <div class="gp-empty-icon"><i class="fas fa-calendar-times"></i></div>
                                        <h3>No Available Slots</h3>
                                        <p>Please contact the doctor's office directly to schedule an appointment.</p>
                                    </div>
                                @endforelse
                            </div>

                            <div id="timeSelection" style="display:none;">
                                <label class="gp-label">Choose a time slot</label>
                                <div class="gp-time-slots-grid" id="timeSlots">
                                    <!-- Time slots populated by JavaScript -->
                                </div>
                                <input type="hidden" name="appointment_date" id="selectedDateTime">
                                @error('appointment_date')
                                    <span class="gp-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Appointment Type --}}
                        <div class="gp-card gp-card-pad" style="margin-bottom:22px;">
                            <div class="gp-card-head" style="margin-bottom:14px;">
                                <h2 class="gp-card-title">Appointment type</h2>
                            </div>

                            @if(count($enabledTypes) > 0)
                                <div class="gp-grid gp-grid-3" style="gap:12px;">
                                    @foreach($enabledTypes as $type)
                                        <div class="gp-appt-type-card" data-type="{{ $type }}" role="button" tabindex="0">
                                            <i class="{{ $appointmentTypes[$type]['icon'] ?? 'fas fa-stethoscope' }}" style="font-size:1.35rem;color:var(--lp-rose-deep);"></i>
                                            <h3>{{ $appointmentTypes[$type]['title'] ?? ucfirst(str_replace('_', ' ', $type)) }}</h3>
                                            <small>{{ $appointmentTypes[$type]['description'] ?? 'Consultation' }}</small>
                                            <input type="radio" name="appointment_type" value="{{ $type }}" class="d-none" style="display:none;" {{ $type === $firstType ? 'checked' : '' }}>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="gp-alert gp-alert-warning" style="margin-bottom:0;">
                                    <i class="fas fa-exclamation-triangle" style="margin-top:2px;"></i>
                                    <span>This doctor has not enabled any appointment types yet. Please contact them directly.</span>
                                </div>
                            @endif

                            @error('appointment_type')
                                <span class="gp-error" style="margin-top:8px;">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Medical Information --}}
                        <div class="gp-card gp-card-pad">
                            <div class="gp-card-head" style="margin-bottom:14px;">
                                <h2 class="gp-card-title">Visit details &amp; medical information</h2>
                            </div>

                            <div class="gp-form-group">
                                <label for="reason" class="gp-label">Reason for visit <span class="req">*</span></label>
                                <textarea name="reason" id="reason" rows="3" required class="gp-textarea @error('reason') is-invalid @enderror" placeholder="Briefly describe the reason for your visit...">{{ old('reason') }}</textarea>
                                @error('reason')<span class="gp-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="gp-form-row" style="margin-bottom:0;">
                                <div class="gp-form-group" style="margin-bottom:0;">
                                    <label for="symptoms" class="gp-label">Current symptoms <span class="opt">(optional)</span></label>
                                    <textarea name="symptoms" id="symptoms" rows="3" class="gp-textarea @error('symptoms') is-invalid @enderror" placeholder="Describe any symptoms...">{{ old('symptoms') }}</textarea>
                                    @error('symptoms')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                                <div class="gp-form-group" style="margin-bottom:0;">
                                    <label for="patient_notes" class="gp-label">Additional notes <span class="opt">(optional)</span></label>
                                    <textarea name="patient_notes" id="patient_notes" rows="3" class="gp-textarea @error('patient_notes') is-invalid @enderror" placeholder="Any additional information...">{{ old('patient_notes') }}</textarea>
                                    @error('patient_notes')<span class="gp-error">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Right Column: Sticky Summary --}}
                    <aside class="gp-sticky" style="display:flex;flex-direction:column;gap:18px;">
                        <div class="gp-card gp-card-pad">
                            <div class="gp-card-head" style="margin-bottom:14px;">
                                <h2 class="gp-card-title">Appointment summary</h2>
                                <span class="gp-pill gp-pill-rose">{{ $doctor->appointment_duration ?? 30 }} min</span>
                            </div>

                            {{-- Doctor Mini Row --}}
                            <div style="display:flex;align-items:center;gap:12px;padding-bottom:14px;margin-bottom:14px;border-bottom:1px solid var(--lp-border-light);">
                                <div class="gp-doc-avatar" style="width:50px;height:50px;transform:none;border-width:2px;box-shadow:0 2px 8px rgba(15,23,42,0.1);">
                                    @if($hasImg)
                                        <img src="{{ asset('storage/' . $doctor->profile_image) }}" alt="{{ $doctor->user->name }}">
                                    @else
                                        <i class="fas fa-user-md" style="font-size:0.95rem;"></i>
                                    @endif
                                </div>
                                <div>
                                    <strong style="display:block;font-family:var(--lp-font-display);font-size:0.95rem;color:var(--lp-ink);">{{ $doctorName }}</strong>
                                    <span style="font-size:0.8rem;color:var(--lp-muted);">{{ $doctor->specialty->name ?? 'General Practice' }}</span>
                                </div>
                            </div>

                            {{-- Summary Box --}}
                            <div class="gp-summary-box" style="margin-bottom:16px;">
                                <div class="gp-summary-row">
                                    <span>Date</span>
                                    <strong id="summaryDate">Not selected</strong>
                                </div>
                                <div class="gp-summary-row">
                                    <span>Time</span>
                                    <strong id="summaryTime">Not selected</strong>
                                </div>
                                <div class="gp-summary-row">
                                    <span>Duration</span>
                                    <strong>{{ $doctor->appointment_duration ?? 30 }} minutes</strong>
                                </div>
                                <div class="gp-summary-row">
                                    <span>Type</span>
                                    <strong id="summaryType">{{ !empty($firstType) ? ($appointmentTypes[$firstType]['title'] ?? 'Consultation') : 'Not selected' }}</strong>
                                </div>
                            </div>

                            <button type="submit" class="gp-btn gp-btn-rose gp-btn-lg gp-btn-block" id="submitButton" disabled>
                                <i class="fas fa-calendar-plus"></i>
                                Confirm Booking
                            </button>

                            <p style="margin-top:12px;font-size:0.76rem;color:var(--lp-muted);text-align:center;line-height:1.5;">
                                By booking, you agree to our <a href="#" style="color:var(--lp-rose-deep);font-weight:600;">terms of service</a> and <a href="#" style="color:var(--lp-rose-deep);font-weight:600;">privacy policy</a>.
                            </p>
                        </div>

                        {{-- Important Reminders (Dark Card) --}}
                        <div class="gp-tip-card">
                            <h3>Important Reminders</h3>
                            <ul class="gp-tip-list">
                                <li><span class="ck">&#10003;</span> <span>Arrive 15 minutes early for in-person visits</span></li>
                                <li><span class="ck">&#10003;</span> <span>Bring valid ID and insurance information</span></li>
                                <li><span class="ck">&#10003;</span> <span>Confirmation email will be sent shortly</span></li>
                                @if(!$doctor->auto_approve_appointments)
                                    <li><span class="ck" style="color:#7DD3FC;">&#8505;</span> <span>Appointment requires doctor's approval</span></li>
                                @endif
                            </ul>
                        </div>
                    </aside>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const availableSlots = @json($availableSlots);
    const dateOptions = document.querySelectorAll('.gp-date-option');
    const timeSelection = document.getElementById('timeSelection');
    const timeSlots = document.getElementById('timeSlots');
    const selectedDateTimeInput = document.getElementById('selectedDateTime');
    const submitButton = document.getElementById('submitButton');

    const summaryDate = document.getElementById('summaryDate');
    const summaryTime = document.getElementById('summaryTime');
    const summaryType = document.getElementById('summaryType');

    let selectedDate = null;
    let selectedTime = null;

    @guest
    const bookingOptions = document.querySelectorAll('.gp-booking-option');
    const guestInfo = document.getElementById('guestInfo');
    const insuranceInfo = document.getElementById('insuranceInfo');
    const registrationInfo = document.getElementById('registrationInfo');
    const bookingTypeInput = document.getElementById('bookingType');

    bookingOptions.forEach(option => {
        option.addEventListener('click', function () {
            bookingOptions.forEach(opt => opt.classList.remove('selected'));

            const type = this.dataset.type;
            bookingTypeInput.value = type;

            if (type === 'guest') {
                this.classList.add('selected');
                guestInfo.style.display = 'block';
                if (insuranceInfo) insuranceInfo.style.display = 'block';
                registrationInfo.style.display = 'none';

                document.querySelectorAll('#guestInfo input[required], #guestInfo select[required]').forEach(field => {
                    field.required = true;
                });
                document.querySelectorAll('#registrationInfo input').forEach(field => {
                    field.required = false;
                });
            } else {
                this.classList.add('selected');
                guestInfo.style.display = 'none';
                if (insuranceInfo) insuranceInfo.style.display = 'none';
                registrationInfo.style.display = 'block';

                document.querySelectorAll('#registrationInfo input').forEach(field => {
                    if (field.id !== 'reg_password_confirmation') {
                        field.required = true;
                    }
                });
                document.querySelectorAll('#guestInfo input, #guestInfo select').forEach(field => {
                    field.required = false;
                });
            }
        });
    });

    if (bookingOptions.length > 0) {
        const desired = "{{ old('booking_type', 'guest') === 'register' ? 'register' : 'guest' }}";
        const targetOpt = document.querySelector('.gp-booking-option[data-type="' + desired + '"]') || bookingOptions[0];
        targetOpt.click();
    }
    @endguest

    dateOptions.forEach(option => {
        option.addEventListener('click', function () {
            dateOptions.forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');

            selectedDate = this.dataset.date;
            selectedTime = null;

            const dateObj = new Date(selectedDate + 'T00:00:00');
            if (summaryDate) {
                summaryDate.textContent = dateObj.toLocaleDateString('en-US', {
                    weekday: 'short',
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                });
            }
            if (summaryTime) summaryTime.textContent = 'Not selected';
            if (selectedDateTimeInput) selectedDateTimeInput.value = '';

            showTimeSlots(selectedDate);
            updateSubmitButton();
        });
    });

    const appointmentTypeCards = document.querySelectorAll('.gp-appt-type-card');
    appointmentTypeCards.forEach(card => {
        card.addEventListener('click', function () {
            appointmentTypeCards.forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');

            const radio = this.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;

            const typeMap = {
                'in_person': 'In-Person Visit',
                'video_call': 'Video Call',
                'phone_call': 'Phone Call'
            };
            if (summaryType && radio) {
                summaryType.textContent = typeMap[radio.value] || radio.value;
            }
        });
    });

    if (appointmentTypeCards.length > 0) {
        appointmentTypeCards[0].click();
    }

    function showTimeSlots(date) {
        const slots = availableSlots[date] || [];
        timeSlots.innerHTML = '';

        if (slots.length === 0) {
            timeSlots.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:#64748B;font-size:0.86rem;margin:0;">No available slots for this date.</p>';
            timeSelection.style.display = 'block';
            return;
        }

        slots.forEach(slot => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'gp-time-slot time-slot';
            button.textContent = formatTime(slot.start_time);
            button.dataset.datetime = `${date} ${slot.start_time}`;
            button.dataset.time = slot.start_time;

            button.addEventListener('click', function () {
                document.querySelectorAll('.time-slot').forEach(btn => btn.classList.remove('selected'));
                this.classList.add('selected');

                selectedTime = this.dataset.time;
                selectedDateTimeInput.value = this.dataset.datetime;

                if (summaryTime) summaryTime.textContent = formatTime(selectedTime);
                updateSubmitButton();
            });

            timeSlots.appendChild(button);
        });

        timeSelection.style.display = 'block';
    }

    function formatTime(time) {
        const [hours, minutes] = time.split(':');
        const date = new Date();
        date.setHours(parseInt(hours, 10), parseInt(minutes, 10));
        return date.toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
    }

    function updateSubmitButton() {
        if (submitButton) {
            submitButton.disabled = !(selectedDate && selectedTime);
        }
    }
});
</script>
@endpush
