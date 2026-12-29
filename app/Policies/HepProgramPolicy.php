<?php

namespace App\Policies;

use App\Models\User;
use App\Models\HepProgram;
use Illuminate\Auth\Access\HandlesAuthorization;

class HepProgramPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the hep program.
     */
    public function view(User $user, HepProgram $program): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPatient()) {
            return (int) $program->patient_id === (int) $user->id;
        }

        if ($user->isHospitalAdmin() && $user->hospital_id) {
            return (int) $program->doctor?->user?->hospital_id === (int) $user->hospital_id;
        }

        // Doctors and their sub-users can view their own HEP programs
        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id;
        if ($effectiveDoctorUserId && $program->doctor) {
            return (int) $program->doctor->user_id === (int) $effectiveDoctorUserId;
        }

        return false;
    }

    /**
     * Determine whether the user can create hep programs.
     */
    public function create(User $user): bool
    {
        return $user->isDoctor() || ($user->isSubUser() && $user->parentUser && $user->parentUser->isDoctor());
    }

    /**
     * Determine whether the user can update the hep program.
     */
    public function update(User $user, HepProgram $program): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id;
        if ($effectiveDoctorUserId && $program->doctor) {
            return (int) $program->doctor->user_id === (int) $effectiveDoctorUserId;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the hep program.
     */
    public function delete(User $user, HepProgram $program): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id;
        if ($effectiveDoctorUserId && $program->doctor) {
            return (int) $program->doctor->user_id === (int) $effectiveDoctorUserId;
        }

        return false;
    }
}
