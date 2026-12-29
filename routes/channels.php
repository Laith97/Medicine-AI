<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// Private user channel - allows users to listen to their own notifications
Broadcast::channel('App.User.{id}', function ($user, $id) {
    try {
        \Log::info('Broadcasting auth attempt', [
            'channel' => 'App.User.' . $id,
            'user_id' => $user ? $user->id : null,
            'requested_id' => $id,
            'user_authenticated' => $user ? true : false
        ]);
        
        // User can only listen to their own channel
        if (!$user) {
            \Log::warning('Broadcasting auth failed: No user');
            return false;
        }
        
        $result = (int) $user->id === (int) $id;
        \Log::info('Broadcasting auth result: ' . ($result ? 'ALLOWED' : 'DENIED'));
        
        return $result;
    } catch (\Exception $e) {
        Log::error('Broadcasting auth error for App.User.' . $id, [
            'error' => $e->getMessage(),
            'user_id' => $user ? $user->id : null,
            'requested_id' => $id
        ]);
        return false;
    }
});

// Alternative user channel naming (used by notification catcher)
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    try {
        if (!$user) {
            return false;
        }
        return (int) $user->id === (int) $id;
    } catch (\Exception $e) {
        Log::error('Broadcasting auth error for App.Models.User.' . $id, [
            'error' => $e->getMessage(),
            'user_id' => $user ? $user->id : null,
            'requested_id' => $id
        ]);
        return false;
    }
});

// General user channel (alternative naming)
Broadcast::channel('user.{id}', function ($user, $id) {
    try {
        if (!$user) {
            return false;
        }
        return (int) $user->id === (int) $id;
    } catch (\Exception $e) {
        Log::error('Broadcasting auth error for user.' . $id, [
            'error' => $e->getMessage(),
            'user_id' => $user ? $user->id : null,
            'requested_id' => $id
        ]);
        return false;
    }
});

// Private user channel (alternative naming)
Broadcast::channel('private-user.{id}', function ($user, $id) {
    try {
        if (!$user) {
            return false;
        }
        return (int) $user->id === (int) $id;
    } catch (\Exception $e) {
        Log::error('Broadcasting auth error for private-user.' . $id, [
            'error' => $e->getMessage(),
            'user_id' => $user ? $user->id : null,
            'requested_id' => $id
        ]);
        return false;
    }
});

// Doctor-specific channels (supports sub-users inheriting parent doctor)
Broadcast::channel('doctor.{doctorId}', function ($user, $doctorId) {
    try {
        if (!$user) {
            return false;
        }

        $effectiveDoctor = method_exists($user, 'getEffectiveDoctor') ? $user->getEffectiveDoctor() : $user->doctor;
        $effectiveDoctorUser = method_exists($user, 'getEffectiveDoctorUser') ? $user->getEffectiveDoctorUser() : null;

        if (!$user->isDoctor() && !($user->isSubUser() && $effectiveDoctor)) {
            return false;
        }

        $userDoctorId = $effectiveDoctor ? (int) $effectiveDoctor->id : null;
        $effectiveUserId = $effectiveDoctorUser ? (int) $effectiveDoctorUser->id : (int) $user->id;

        return ($userDoctorId && (int) $doctorId === $userDoctorId) || ((int) $doctorId === $effectiveUserId);
    } catch (\Exception $e) {
        Log::error('Broadcasting auth error for doctor.' . $doctorId, [
            'error' => $e->getMessage(),
            'user_id' => $user ? $user->id : null,
            'user_role' => $user ? $user->role : null
        ]);
        return false;
    }
});

// Admin channels
Broadcast::channel('admin', function ($user) {
    return $user->role === 'admin';
});

// Clinic staff channels (admin, hospital_admin, manager, supervisor)
Broadcast::channel('clinic-staff', function ($user) {
    return in_array($user->role, ['admin', 'hospital_admin', 'manager', 'supervisor']);
});

// Today's appointments channel for real-time clinic updates (staff only — no patients)
Broadcast::channel('appointments.today', function ($user) {
    return $user && in_array($user->role, ['doctor', 'admin', 'hospital_admin', 'manager', 'supervisor'], true);
});

// General appointments channel (staff only)
Broadcast::channel('appointments', function ($user) {
    return $user && in_array($user->role, ['doctor', 'admin', 'hospital_admin', 'manager', 'supervisor'], true);
});

// Appointment channels
Broadcast::channel('appointment.{appointmentId}', function ($user, $appointmentId) {
    // Allow both patient and doctor to listen to appointment updates
    $appointment = \App\Models\Appointment::find($appointmentId);

    if (!$appointment) {
        return false;
    }

    // Patient can listen to their appointments
    if ($user->id === $appointment->patient_id) {
        return true;
    }

    // Doctor can listen to appointments with their patients
    if ($user->role === 'doctor' && $user->doctor && $user->doctor->id === $appointment->doctor_id) {
        return true;
    }

    return false;
});

// Clinical Alerts channel
Broadcast::channel('clinical-alerts', function ($user) {
    return in_array($user->role, ['doctor', 'admin', 'hospital_admin', 'nurse', 'specialist']);
});

// Presence channels (used by laravel-notification-catcher.js)
Broadcast::channel('doctors', function ($user) {
    return in_array($user->role, ['doctor', 'admin', 'hospital_admin'])
        ? ['id' => $user->id, 'name' => $user->name, 'role' => $user->role]
        : false;
});

Broadcast::channel('online-doctors', function ($user) {
    return $user->role === 'doctor'
        ? ['id' => $user->id, 'name' => $user->name]
        : false;
});

Broadcast::channel('doctor-room.{id}', function ($user, $id) {
    if (!$user) {
        return false;
    }

    $userDoctorId = $user->doctor?->id;
    if ((int) $user->id === (int) $id || ($userDoctorId && (int) $userDoctorId === (int) $id)) {
        return ['id' => $user->id, 'name' => $user->name, 'role' => $user->role];
    }

    if ($user->role === 'admin') {
        return true;
    }

    if ($user->role === 'hospital_admin' && $user->hospital_id) {
        $targetHospitalId = \App\Models\User::whereKey($id)->value('hospital_id');
        if ($targetHospitalId && (int) $targetHospitalId === (int) $user->hospital_id) {
            return true;
        }
    }

    return false;
});

// Hospital KPI channels (admin or same-hospital staff)
Broadcast::channel('kpi.{hospitalKey}', function ($user, $hospitalKey) {
    if (!$user) {
        return false;
    }
    if ($user->role === 'admin') {
        return true;
    }
    return in_array($user->role, ['hospital_admin', 'doctor'], true)
        && $user->hospital_id
        && (int) $user->hospital_id === (int) $hospitalKey;
});

Broadcast::channel('kpi.{hospitalKey}.{kpiName}', function ($user, $hospitalKey, $kpiName) {
    if (!$user) {
        return false;
    }
    if ($user->role === 'admin') {
        return true;
    }
    return in_array($user->role, ['hospital_admin', 'doctor'], true)
        && $user->hospital_id
        && (int) $user->hospital_id === (int) $hospitalKey;
});

// Hospital KPI alert channels (admin or same-hospital staff)
Broadcast::channel('alerts.{hospitalKey}', function ($user, $hospitalKey) {
    if (!$user) {
        return false;
    }
    if ($user->role === 'admin') {
        return true;
    }
    return in_array($user->role, ['hospital_admin', 'doctor'], true)
        && $user->hospital_id
        && (int) $user->hospital_id === (int) $hospitalKey;
});

Broadcast::channel('alerts.{hospitalKey}.{alertLevel}', function ($user, $hospitalKey, $alertLevel) {
    if (!$user) {
        return false;
    }
    if ($user->role === 'admin') {
        return true;
    }
    return in_array($user->role, ['hospital_admin', 'doctor'], true)
        && $user->hospital_id
        && (int) $user->hospital_id === (int) $hospitalKey;
});

Broadcast::channel('alerts.user.{userId}', function ($user, $userId) {
    return $user && (int) $user->id === (int) $userId;
});
