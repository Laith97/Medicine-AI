@extends('layouts.kiosk')

@section('title', 'Select Your Appointment | MedCura AI Kiosk')

@section('content')
<div class="text-center">
    <!-- Progress Indicator -->
    <div class="kiosk-progress mb-4">
        <div class="progress-step completed">1</div>
        <div class="progress-step active">2</div>
        <div class="progress-step">3</div>
        <div class="progress-step">4</div>
    </div>

    <!-- Header -->
    <div class="mb-5">
        <i class="fas fa-calendar-alt text-primary" style="font-size: 4rem; margin-bottom: 2rem;"></i>
        <h1 class="display-5 fw-bold mb-3">Select Your Appointment</h1>
        <p class="lead text-muted mb-4" style="font-size: 1.3rem;">
            Multiple appointments matched your search. Please select yours to continue.
        </p>
    </div>

    <!-- Results List -->
    <div class="kiosk-card text-start">
        @forelse($appointments as $appointment)
            <a href="{{ route('kiosk.checkin.verify', $appointment['id']) }}"
               class="kiosk-btn kiosk-btn-secondary w-100 mb-3 d-block text-start text-decoration-none">
                <div class="d-flex justify-content-between align-items-center w-100 flex-wrap gap-2">
                    <div>
                        <div class="fw-bold fs-5">{{ $appointment['patient_name'] ?? 'Patient' }}</div>
                        <div class="small text-muted">
                            <i class="fas fa-user-md me-1"></i>{{ $appointment['doctor_name'] ?? 'N/A' }}
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold">
                            <i class="fas fa-calendar me-1"></i>{{ $appointment['appointment_date'] ?? '' }}
                        </div>
                        <div class="small text-muted">
                            <i class="fas fa-clock me-1"></i>
                            {{ $appointment['start_time'] ?? '' }} - {{ $appointment['end_time'] ?? '' }}
                        </div>
                    </div>
                </div>
            </a>
        @empty
            <div class="text-center py-4">
                <i class="fas fa-search-minus text-muted fa-2x mb-3"></i>
                <p class="mb-0 text-muted">No matching appointments were found.</p>
            </div>
        @endforelse

        <div class="mt-4">
            <a href="{{ route('kiosk.checkin.search') }}" class="kiosk-btn kiosk-btn-secondary w-100">
                <i class="fas fa-arrow-left me-2"></i>
                Back to Search
            </a>
        </div>
    </div>
</div>
@endsection
