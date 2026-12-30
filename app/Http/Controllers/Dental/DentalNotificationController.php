<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DentalNotificationController extends Controller
{
    public const FLAG_FIELDS = [
        'in_app_enabled',
        'email_enabled',
        'sms_enabled',
        'respect_quiet_hours',
        'appointment_booked',
        'appointment_reminder',
        'appointment_confirmed',
        'appointment_cancelled',
        'appointment_completed',
        'appointment_no_show',
        'diagnosis_submitted',
        'review_submitted',
        'voice_transcription_completed',
        'system_alert',
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $query = $filter === 'unread'
            ? $user->unreadNotifications()
            : $user->notifications();

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = $user->unreadNotifications()->count();

        return view('dental.notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filter' => $filter,
        ]);
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return back()->with('dental_success', __('dental.notifications.marked_read'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('dental_success', __('dental.notifications.all_read'));
    }

    public function preferences(Request $request)
    {
        $preferences = NotificationPreference::firstOrCreate(['user_id' => $request->user()->id]);

        return view('dental.notifications.preferences', [
            'preferences' => $preferences,
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $preferences = NotificationPreference::firstOrCreate(['user_id' => $request->user()->id]);

        $validated = $request->validate([
            'in_app_enabled' => ['nullable', 'boolean'],
            'email_enabled' => ['nullable', 'boolean'],
            'sms_enabled' => ['nullable', 'boolean'],
            'respect_quiet_hours' => ['nullable', 'boolean'],
            'frequency' => ['nullable', Rule::in(['immediate', 'hourly', 'daily', 'weekly'])],
            'quiet_hours_start' => ['nullable', 'date_format:H:i'],
            'quiet_hours_end' => ['nullable', 'date_format:H:i'],
            'in_app_sound' => ['nullable', 'boolean'],
            'in_app_desktop' => ['nullable', 'boolean'],
            'appointment_booked' => ['nullable', 'boolean'],
            'appointment_reminder' => ['nullable', 'boolean'],
            'appointment_status_changed' => ['nullable', 'boolean'],
            'appointment_confirmed' => ['nullable', 'boolean'],
            'appointment_cancelled' => ['nullable', 'boolean'],
            'appointment_completed' => ['nullable', 'boolean'],
            'appointment_no_show' => ['nullable', 'boolean'],
            'diagnosis_submitted' => ['nullable', 'boolean'],
            'review_submitted' => ['nullable', 'boolean'],
            'voice_transcription_completed' => ['nullable', 'boolean'],
            'system_alert' => ['nullable', 'boolean'],
        ]);

        $updates = [];

        foreach ([
            'in_app_enabled', 'email_enabled', 'sms_enabled', 'respect_quiet_hours',
            'in_app_sound', 'in_app_desktop',
            'appointment_booked', 'appointment_reminder', 'appointment_status_changed',
            'appointment_confirmed', 'appointment_cancelled', 'appointment_completed',
            'appointment_no_show', 'diagnosis_submitted', 'review_submitted',
            'voice_transcription_completed', 'system_alert',
        ] as $flag) {
            if (array_key_exists($flag, $validated)) {
                $updates[$flag] = $request->boolean($flag);
            }
        }

        foreach (['frequency', 'quiet_hours_start', 'quiet_hours_end'] as $field) {
            if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                $updates[$field] = $validated[$field];
            }
        }

        if (! empty($updates)) {
            $preferences->fill($updates)->save();
        }

        return redirect()
            ->route('dental.notifications.preferences')
            ->with('dental_success', __('dental.notifications.preferences_saved'));
    }
}
