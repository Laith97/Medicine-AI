<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\DailyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class VideoCallController extends Controller
{
    protected $dailyService;

    public function __construct(DailyService $dailyService)
    {
        $this->dailyService = $dailyService;
    }

    /**
     * Get patient phone number
     */
    public function getPatientPhone($appointmentId)
    {
        $appointment = Appointment::findOrFail($appointmentId);

        // Only doctor can view patient phone
        if (Auth::id() !== $appointment->doctor->user_id) {
            abort(403);
        }

        $patientPhone = $appointment->patient_phone;

        if (!$patientPhone) {
            return response()->json(['error' => 'Patient phone number not available'], 400);
        }

        return response()->json([
            'success' => true,
            'phone' => $patientPhone,
            'patient_name' => $appointment->patient->name,
        ]);
    }

    /**
     * Generate video token for appointment
     */
    public function generateVideoToken(Request $request, $appointmentId)
    {
        $appointment = Appointment::with('doctor')->findOrFail($appointmentId);

        $isDoctor = $appointment->doctor && Auth::id() === $appointment->doctor->user_id;
        $isPatient = Auth::id() === $appointment->patient_id;

        if (!$isDoctor && !$isPatient) {
            abort(403);
        }

        try {
            $roomName = $appointment->meeting_id ?: ('appt-' . $appointment->id . '-' . Str::lower(Str::random(12)));

            // Create private room (reuses existing if already created on Daily.co)
            $room = $this->dailyService->createRoom($roomName, 120);

            $tokenData = $this->dailyService->createMeetingToken(
                $roomName,
                Auth::user()->name ?? 'Participant',
                $isDoctor
            );

            $appointment->update([
                'meeting_link' => route('video.room', ['appointment' => $appointmentId]),
                'meeting_id' => $roomName,
            ]);

            $roomUrl = $room['url'] ?? ('https://' . config('daily.domain') . '/' . $roomName);

            return response()->json([
                'roomUrl' => $roomUrl,
                'roomName' => $roomName,
                'token' => $tokenData['token'] ?? null,
            ]);
        } catch (\Exception $e) {
            \Log::error('Video token error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to create video room',
                'message' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Render the secure video room for an appointment.
     */
    public function room(Request $request, $appointmentId)
    {
        $appointment = Appointment::with('doctor')->findOrFail($appointmentId);

        $user = Auth::user();
        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id ?? $user->id;
        $isDoctor = $appointment->doctor && (int) $effectiveDoctorUserId === (int) $appointment->doctor->user_id;
        $isPatient = (int) $user->id === (int) $appointment->patient_id;

        if (!$isDoctor && !$isPatient) {
            abort(403);
        }

        // Patient experience guard: block video for terminal states and non-video types
        if (in_array($appointment->status, ['cancelled', 'completed', 'no_show'])) {
            return view('video.room-error', [
                'appointment' => $appointment,
                'error' => 'This video call is no longer available because the appointment is ' . str_replace('_', ' ', $appointment->status) . '.'
            ]);
        }

        if ($appointment->appointment_type !== 'video_call') {
            return view('video.room-error', [
                'appointment' => $appointment,
                'error' => 'This appointment is a ' . str_replace('_', ' ', $appointment->appointment_type) . ' appointment and does not have a video room.'
            ]);
        }

        // Create private room if not exists and issue per-participant meeting token
        $roomName = $appointment->meeting_id ?: ('appt-' . $appointment->id . '-' . Str::lower(Str::random(12)));
        $roomUrl = 'https://' . config('daily.domain') . '/' . $roomName;
        $meetingToken = null;

        try {
            if (!$appointment->meeting_id) {
                $room = $this->dailyService->createRoom($roomName, 120);
                $roomUrl = $room['url'] ?? $roomUrl;
                $appointment->update(['meeting_id' => $roomName]);
                \Log::info('Private video room created successfully', ['appointment_id' => $appointment->id]);
            }

            $tokenData = $this->dailyService->createMeetingToken(
                $roomName,
                $user->name ?? 'Participant',
                $isDoctor
            );
            $meetingToken = $tokenData['token'] ?? null;
        } catch (\Exception $e) {
            \Log::error('Failed to prepare video room', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage()
            ]);
            return view('video.room-error', [
                'appointment' => $appointment,
                'error' => 'Unable to prepare secure video room. Please contact support.'
            ]);
        }

        return view('video.room', compact('appointment', 'roomUrl', 'meetingToken'));
    }

    /**
     * End video call
     */
    public function endVideoCall($appointmentId)
    {
        $appointment = Appointment::findOrFail($appointmentId);

        if (Auth::id() !== $appointment->doctor->user_id) {
            abort(403);
        }

        if ($appointment->meeting_id) {
            $this->dailyService->deleteRoom($appointment->meeting_id);
        }

        $appointment->update(['status' => 'completed']);

        return response()->json(['success' => true]);
    }
}
