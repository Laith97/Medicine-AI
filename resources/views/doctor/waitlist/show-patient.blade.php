@extends('layouts.doctor')

@section('title', 'Waitlist Patient Details')

@section('styles')
<style>
    .patient-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #fff;
        padding: 1.75rem 2rem;
        border-radius: 0.75rem;
        margin-bottom: 1.5rem;
    }
    .info-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
    }
    .info-label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6b7280;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }
    .info-value {
        font-size: 0.95rem;
        color: #111827;
        font-weight: 500;
    }
</style>
@endsection

@section('content')
<div class="doctor-page">
    <div class="doctor-container">
        <div class="patient-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <a href="{{ route('doctor.waitlist.manage') }}" class="text-white-50 text-decoration-none small d-inline-block mb-2">
                    <i class="fas fa-arrow-left me-1"></i> Back to Waitlist
                </a>
                <h1 class="h3 mb-1">{{ $waitlist->patient->name ?? 'Patient' }}</h1>
                <p class="mb-0 opacity-75">{{ $waitlist->patient->email ?? '' }}</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <span class="badge bg-light text-dark text-capitalize px-3 py-2">
                    {{ ucfirst(str_replace('_', ' ', $waitlist->status ?? 'unknown')) }}
                </span>
                <span class="badge bg-warning text-dark text-capitalize px-3 py-2">
                    {{ ucfirst($waitlist->priority_level ?? 'medium') }} Priority
                </span>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="info-card h-100">
                    <h2 class="h5 mb-4">Patient &amp; Request Details</h2>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="info-label">Patient Name</div>
                            <div class="info-value">{{ $waitlist->patient->name ?? 'N/A' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Email</div>
                            <div class="info-value">{{ $waitlist->patient->email ?? 'N/A' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Phone</div>
                            <div class="info-value">{{ $waitlist->patient->phone ?? 'N/A' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Service Type</div>
                            <div class="info-value text-capitalize">{{ str_replace('_', ' ', $waitlist->service_type ?? 'N/A') }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Priority Level</div>
                            <div class="info-value text-capitalize">{{ $waitlist->priority_level ?? 'medium' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Max Wait Days</div>
                            <div class="info-value">{{ $waitlist->max_wait_days ? $waitlist->max_wait_days . ' days' : 'N/A' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Preferred Time Slots</div>
                            <div class="info-value">
                                @if(!empty($waitlist->preferred_time_slots) && is_array($waitlist->preferred_time_slots))
                                    {{ implode(', ', $waitlist->preferred_time_slots) }}
                                @else
                                    N/A
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Preferred Days</div>
                            <div class="info-value">
                                @if(!empty($waitlist->preferred_days) && is_array($waitlist->preferred_days))
                                    {{ implode(', ', $waitlist->preferred_days) }}
                                @else
                                    N/A
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Joined</div>
                            <div class="info-value">
                                {{ $waitlist->created_at ? $waitlist->created_at->format('M j, Y g:i A') : 'N/A' }}
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label">Notification Channels</div>
                            <div class="info-value">
                                @if(!empty($waitlist->notification_channels) && is_array($waitlist->notification_channels))
                                    {{ implode(', ', $waitlist->notification_channels) }}
                                @else
                                    N/A
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="info-card h-100">
                    <h2 class="h5 mb-4">Patient Preferences</h2>
                    @if($waitlist->patientPreferences && $waitlist->patientPreferences->isNotEmpty())
                        @foreach($waitlist->patientPreferences as $preference)
                            <div class="mb-4 pb-3 border-bottom">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="info-label">Preferred Times</div>
                                        <div class="info-value">
                                            @if(!empty($preference->preferred_times) && is_array($preference->preferred_times))
                                                {{ implode(', ', $preference->preferred_times) }}
                                            @else
                                                N/A
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">Preferred Days</div>
                                        <div class="info-value">
                                            @if(!empty($preference->preferred_days) && is_array($preference->preferred_days))
                                                {{ implode(', ', $preference->preferred_days) }}
                                            @else
                                                N/A
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">Auto-Accept Threshold</div>
                                        <div class="info-value">{{ $preference->auto_accept_threshold ?? 'N/A' }}</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">Max Travel Distance</div>
                                        <div class="info-value">{{ $preference->max_travel_distance ?? 'N/A' }}</div>
                                    </div>
                                    <div class="col-12">
                                        <div class="info-label">Special Requirements</div>
                                        <div class="info-value">{{ $preference->special_requirements ?: 'None' }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <p class="text-muted mb-0">No saved preferences for this patient.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="info-card">
            <h2 class="h5 mb-4">Slot Offers &amp; Waitlist Entries</h2>
            @if($waitlist->entries && $waitlist->entries->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Slot Date</th>
                                <th>Slot Time</th>
                                <th>Status</th>
                                <th>Offered At</th>
                                <th>Response Deadline</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($waitlist->entries as $entry)
                                <tr>
                                    <td>{{ $entry->slot_date ? $entry->slot_date->format('M j, Y') : 'N/A' }}</td>
                                    <td>{{ $entry->slot_time ? $entry->slot_time->format('g:i A') : 'N/A' }}</td>
                                    <td>
                                        <span class="badge bg-secondary text-capitalize">{{ $entry->status ?? 'pending' }}</span>
                                    </td>
                                    <td>{{ $entry->offered_at ? $entry->offered_at->format('M j, Y g:i A') : 'N/A' }}</td>
                                    <td>{{ $entry->response_deadline ? $entry->response_deadline->format('M j, Y g:i A') : 'N/A' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0">No slot offers have been sent for this waitlist entry yet.</p>
            @endif
        </div>
    </div>
</div>
@endsection
