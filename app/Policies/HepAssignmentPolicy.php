<?php

namespace App\Policies;

use App\Models\User;
use App\Models\HepAssignment;
use Illuminate\Auth\Access\HandlesAuthorization;

class HepAssignmentPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the HEP assignment.
     */
    public function view(User $user, HepAssignment $assignment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Patients can view their own assignments
        if ($user->isPatient()) {
            return (int) $assignment->patient_id === (int) $user->id;
        }

        if ($user->isHospitalAdmin() && $user->hospital_id) {
            return (int) $assignment->hepProgram?->doctor?->user?->hospital_id === (int) $user->hospital_id;
        }

        // Doctors and their sub-users can view assignments they created or own
        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id;
        if ($effectiveDoctorUserId) {
            return (int) $assignment->assigned_by === (int) $effectiveDoctorUserId
                || (int) $assignment->hepProgram?->doctor?->user_id === (int) $effectiveDoctorUserId;
        }

        return false;
    }

    /**
     * Determine whether the user can update the HEP assignment.
     */
    public function update(User $user, HepAssignment $assignment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Patients can update their own progress (not assignment details)
        if ($user->isPatient()) {
            return (int) $assignment->patient_id === (int) $user->id;
        }

        // Doctors and their sub-users can update assignments they created or own
        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id;
        if ($effectiveDoctorUserId) {
            return (int) $assignment->assigned_by === (int) $effectiveDoctorUserId
                || (int) $assignment->hepProgram?->doctor?->user_id === (int) $effectiveDoctorUserId;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the HEP assignment.
     */
    public function delete(User $user, HepAssignment $assignment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id;
        if ($effectiveDoctorUserId) {
            return (int) $assignment->assigned_by === (int) $effectiveDoctorUserId;
        }

        return false;
    }

    /**
     * Determine whether the user can view progress data for the assignment.
     */
    public function viewProgress(User $user, HepAssignment $assignment): bool
    {
        return $this->view($user, $assignment);
    }

    /**
     * Determine whether the user can export data for the assignment.
     */
    public function export(User $user, HepAssignment $assignment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPatient()) {
            return (int) $assignment->patient_id === (int) $user->id;
        }

        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id;
        if ($effectiveDoctorUserId) {
            return (int) $assignment->assigned_by === (int) $effectiveDoctorUserId
                || (int) $assignment->hepProgram?->doctor?->user_id === (int) $effectiveDoctorUserId;
        }

        return false;
    }
}
