<?php

namespace App\Support;

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DentalClinicContext
{
    public function __construct(public readonly Hospital $clinic) {}

    public function clinicId(): int
    {
        return (int) $this->clinic->id;
    }

    /**
     * Parse a comma/semicolon-separated (Latin or Arabic) allergies string into a clean array.
     *
     * @return array<int, string>
     */
    public static function parseAllergies(?string $raw): array
    {
        $parts = preg_split('/[,;،]+/u', (string) $raw) ?: [];

        return array_values(array_unique(array_filter(array_map(
            fn (string $item): string => trim($item),
            $parts
        ))));
    }

    /**
     * Return user IDs of all doctors belonging to this dental clinic.
     *
     * @return array<int, int>
     */
    public function clinicDoctorUserIds(): array
    {
        return User::query()
            ->where('hospital_id', $this->clinic->id)
            ->where('role', 'doctor')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Return Doctor profile IDs belonging to this dental clinic.
     *
     * @return array<int, int>
     */
    public function clinicDoctorIds(): array
    {
        $userIds = $this->clinicDoctorUserIds();
        if (empty($userIds)) {
            return [];
        }

        return Doctor::query()
            ->whereIn('user_id', $userIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Return all active Doctor models belonging to this dental clinic.
     */
    public function clinicDoctors(): Collection
    {
        $userIds = $this->clinicDoctorUserIds();
        if (empty($userIds)) {
            return collect();
        }

        return Doctor::with('user')
            ->whereIn('user_id', $userIds)
            ->where('is_active', true)
            ->get();
    }

    /**
     * Query strictly scoped to patients belonging to this dental clinic.
     * Legacy fallback relationships (primary_doctor_id / appointments) only match
     * patients without an explicit hospital_id so other clinics' patients never leak.
     */
    public function clinicPatientsQuery(): Builder
    {
        $clinicId = $this->clinic->id;
        $doctorUserIds = $this->clinicDoctorUserIds();
        $doctorIds = $this->clinicDoctorIds();

        return User::query()
            ->where('role', 'patient')
            ->where(function (Builder $q) use ($clinicId, $doctorUserIds, $doctorIds) {
                $q->where('hospital_id', $clinicId);

                if (! empty($doctorUserIds) || ! empty($doctorIds)) {
                    $q->orWhere(function (Builder $legacy) use ($doctorUserIds, $doctorIds) {
                        $legacy->whereNull('hospital_id')
                            ->where(function (Builder $inner) use ($doctorUserIds, $doctorIds) {
                                if (! empty($doctorUserIds)) {
                                    $inner->whereIn('primary_doctor_id', $doctorUserIds);
                                }

                                if (! empty($doctorIds)) {
                                    $method = ! empty($doctorUserIds) ? 'orWhereHas' : 'whereHas';
                                    $inner->{$method}('appointments', function (Builder $aq) use ($doctorIds) {
                                        $aq->whereIn('doctor_id', $doctorIds);
                                    });
                                }
                            });
                    });
                }
            });
    }

    /**
     * Strict tenant check for a patient record.
     */
    public function canAccessPatient(User $patient): bool
    {
        if ($patient->role !== 'patient') {
            return false;
        }

        // If the patient is explicitly tied to a different hospital, deny immediately.
        if ($patient->hospital_id !== null && (int) $patient->hospital_id !== (int) $this->clinic->id) {
            return false;
        }

        if ((int) $patient->hospital_id === (int) $this->clinic->id) {
            return true;
        }

        return $this->clinicPatientsQuery()->whereKey($patient->id)->exists();
    }

    /**
     * Resolve the default Doctor profile for an acting user within this clinic.
     */
    public function resolveDoctorForUser(?User $user): ?Doctor
    {
        if (! $user) {
            return $this->clinicDoctors()->first();
        }

        $clinicDoctorIds = $this->clinicDoctorIds();

        // Check the user's own Doctor profile first (supports Associate Dentists & Hygienists).
        $ownDoctor = $user->doctor;
        if ($ownDoctor && in_array((int) $ownDoctor->id, $clinicDoctorIds, true)) {
            return $ownDoctor;
        }

        $effective = $user->getEffectiveDoctor();
        if ($effective && in_array((int) $effective->id, $clinicDoctorIds, true)) {
            return $effective;
        }

        return $this->clinicDoctors()->first();
    }
}
