@extends('master')

@section('title', 'Notification Preferences')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-bell me-2"></i>
                        Notification Preferences
                    </h4>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-4">
                        Customize which notifications you receive and how you want to receive them.
                    </p>

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle me-2"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('notifications.preferences.update') }}">
                        @csrf

                        <h5 class="mb-3"><i class="bi bi-send me-2 text-primary"></i>Delivery Channels</h5>
                        <div class="notification-category mb-4">
                            @foreach (['in_app_enabled' => 'In-App Notifications', 'email_enabled' => 'Email Notifications', 'sms_enabled' => 'SMS Notifications'] as $field => $label)
                                <div class="notification-item mb-2 p-3 border rounded">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="{{ $field }}" id="{{ $field }}" value="1"
                                            {{ $userPreferences->{$field} ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="{{ $field }}">{{ $label }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <h5 class="mb-3"><i class="bi bi-clock me-2 text-primary"></i>Delivery Timing</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="frequency">Frequency</label>
                                <select class="form-select" id="frequency" name="frequency">
                                    @foreach (['immediate', 'hourly', 'daily', 'weekly'] as $option)
                                        <option value="{{ $option }}" {{ $userPreferences->frequency === $option ? 'selected' : '' }}>{{ ucfirst($option) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold" for="quiet_hours_start">Quiet Hours Start</label>
                                <input class="form-control" type="time" id="quiet_hours_start" name="quiet_hours_start"
                                    value="{{ $userPreferences->quiet_hours_start ? \Carbon\Carbon::parse($userPreferences->quiet_hours_start)->format('H:i') : '' }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold" for="quiet_hours_end">Quiet Hours End</label>
                                <input class="form-control" type="time" id="quiet_hours_end" name="quiet_hours_end"
                                    value="{{ $userPreferences->quiet_hours_end ? \Carbon\Carbon::parse($userPreferences->quiet_hours_end)->format('H:i') : '' }}">
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="respect_quiet_hours" id="respect_quiet_hours" value="1"
                                        {{ $userPreferences->respect_quiet_hours ? 'checked' : '' }}>
                                    <label class="form-check-label" for="respect_quiet_hours">Respect quiet hours</label>
                                </div>
                            </div>
                        </div>

                        <h5 class="mb-3"><i class="bi bi-list-check me-2 text-primary"></i>Notification Types</h5>
                        @foreach ($notificationTypes->groupBy('category') as $category => $types)
                            <div class="mb-4">
                                <h6 class="fw-bold text-capitalize mb-3">{{ str_replace('_', ' ', $category) }}</h6>
                                @foreach ($types as $type)
                                    @php $isEditable = $editableColumns->has($type->type); @endphp
                                    <div class="notification-item mb-2 p-3 border rounded">
                                        <div class="form-check form-switch mb-1">
                                            <input class="form-check-input" type="checkbox"
                                                name="preferences[{{ $type->type }}]" id="pref-{{ $type->id }}" value="1"
                                                {{ $isEditable ? ($userPreferences->{$type->type} ? 'checked' : '') : 'checked disabled' }}>
                                            <label class="form-check-label fw-semibold" for="pref-{{ $type->id }}">
                                                {{ $type->name }}
                                            </label>
                                        </div>
                                        <p class="text-muted mb-1 small">{{ $type->description }}</p>
                                        <small class="text-muted">Default channels: {{ implode(', ', (array) $type->default_channels) }}</small>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach

                        <h5 class="mb-3"><i class="bi bi-hourglass-split me-2 text-primary"></i>Waitlist Channels</h5>
                        <div class="notification-category mb-4">
                            @foreach (['database' => 'In-App', 'mail' => 'Email', 'sms' => 'SMS'] as $channel => $label)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="waitlist_channels[]"
                                        id="waitlist-channel-{{ $channel }}" value="{{ $channel }}"
                                        {{ in_array($channel, (array) $userPreferences->waitlist_channels, true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="waitlist-channel-{{ $channel }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2 me-1"></i>Save Preferences
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
