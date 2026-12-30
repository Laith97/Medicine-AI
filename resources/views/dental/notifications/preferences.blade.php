@extends('layouts.dental')

@section('title', __('dental.notifications.preferences'))
@section('header', __('dental.notifications.preferences'))

@section('content')
@php
    $channels = [
        'in_app_enabled' => __('dental.notifications.channels.in_app'),
        'email_enabled' => __('dental.notifications.channels.email'),
        'sms_enabled' => __('dental.notifications.channels.sms'),
    ];
    $inAppOptions = [
        'in_app_sound' => __('dental.notifications.in_app_options.sound'),
        'in_app_desktop' => __('dental.notifications.in_app_options.desktop'),
    ];
    $types = [
        'appointment_booked' => __('dental.notifications.types.appointment_booked'),
        'appointment_reminder' => __('dental.notifications.types.appointment_reminder'),
        'appointment_confirmed' => __('dental.notifications.types.appointment_confirmed'),
        'appointment_status_changed' => __('dental.notifications.types.appointment_status_changed'),
        'appointment_cancelled' => __('dental.notifications.types.appointment_cancelled'),
        'appointment_completed' => __('dental.notifications.types.appointment_completed'),
        'appointment_no_show' => __('dental.notifications.types.appointment_no_show'),
        'diagnosis_submitted' => __('dental.notifications.types.diagnosis_submitted'),
        'review_submitted' => __('dental.notifications.types.review_submitted'),
        'voice_transcription_completed' => __('dental.notifications.types.voice_transcription_completed'),
        'system_alert' => __('dental.notifications.types.system_alert'),
    ];
@endphp

<div class="space-y-6">
    <div class="flex items-center justify-between gap-3">
        <p class="text-xs text-slate-500 max-w-xl">{{ __('dental.notifications.preferences_subtitle') }}</p>
        <a href="{{ route('dental.notifications.index') }}"
           class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 shrink-0">
            ← {{ __('dental.notifications.back_to_list') }}
        </a>
    </div>

    <form method="POST" action="{{ route('dental.notifications.preferences.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Delivery Channels --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.notifications.delivery_channels') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach($channels as $field => $label)
                    <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 cursor-pointer hover:bg-slate-50">
                        <input type="hidden" name="{{ $field }}" value="0">
                        <input type="checkbox" name="{{ $field }}" value="1"
                               class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                               {{ $preferences->{$field} ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>

        {{-- In-App Behaviour --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.notifications.in_app_title') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($inAppOptions as $field => $label)
                    <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 cursor-pointer hover:bg-slate-50">
                        <input type="hidden" name="{{ $field }}" value="0">
                        <input type="checkbox" name="{{ $field }}" value="1"
                               class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                               {{ $preferences->{$field} ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>

        {{-- Delivery Timing --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.notifications.delivery_timing') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.notifications.frequency') }}</label>
                    <select name="frequency" class="w-full rounded-xl border-slate-200 text-sm">
                        @foreach(['immediate', 'hourly', 'daily', 'weekly'] as $option)
                            <option value="{{ $option }}" {{ $preferences->frequency === $option ? 'selected' : '' }}>
                                {{ __('dental.notifications.frequencies.' . $option) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.notifications.quiet_start') }}</label>
                    <input type="time" name="quiet_hours_start"
                           value="{{ $preferences->quiet_hours_start ? \Carbon\Carbon::parse($preferences->quiet_hours_start)->format('H:i') : '' }}"
                           class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.notifications.quiet_end') }}</label>
                    <input type="time" name="quiet_hours_end"
                           value="{{ $preferences->quiet_hours_end ? \Carbon\Carbon::parse($preferences->quiet_hours_end)->format('H:i') : '' }}"
                           class="w-full rounded-xl border-slate-200 text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2.5 text-sm font-medium text-slate-700 cursor-pointer">
                <input type="hidden" name="respect_quiet_hours" value="0">
                <input type="checkbox" name="respect_quiet_hours" value="1"
                       class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                       {{ $preferences->respect_quiet_hours ? 'checked' : '' }}>
                {{ __('dental.notifications.respect_quiet_hours') }}
            </label>
        </div>

        {{-- Notification Types --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.notifications.notification_types') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($types as $field => $label)
                    <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 cursor-pointer hover:bg-slate-50">
                        <input type="hidden" name="{{ $field }}" value="0">
                        <input type="checkbox" name="{{ $field }}" value="1"
                               class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                               {{ $preferences->{$field} ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                {{ __('dental.common.save') }}
            </button>
        </div>
    </form>
</div>
@endsection
