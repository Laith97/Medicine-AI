<?php

namespace App\Support;

use App\Enums\Dental\DentalStaffRole;
use App\Models\User;

class DentalPermissions
{
    public const RECEPTIONIST_ALLOWED = [
        'dashboard', 'patients', 'appointments', 'finance', 'schedule', 'messages', 'recalls', 'consents',
    ];

    public const CLINICAL_STAFF_ALLOWED = [
        'dashboard', 'patients', 'appointments', 'clinical', 'schedule', 'messages', 'recalls', 'consents', 'operations',
    ];

    public const OWNER_ONLY = [
        'settings', 'analytics', 'staff', 'schedule.manage',
    ];

    public const ALWAYS_ALLOWED = ['notifications', 'profile'];

    public static function role(User $user): string
    {
        if (! $user->isSubUser()) {
            return DentalStaffRole::Owner->value;
        }

        return (string) ($user->sub_user_role ?: DentalStaffRole::Receptionist->value);
    }

    public static function can(User $user, string $feature): bool
    {
        if (! $user->isSubUser()) {
            return true;
        }

        if (in_array($feature, self::ALWAYS_ALLOWED, true)) {
            return true;
        }

        $role = (string) $user->sub_user_role;

        if ($role === DentalStaffRole::Receptionist->value) {
            return in_array($feature, self::RECEPTIONIST_ALLOWED, true);
        }

        if (in_array($role, [
            DentalStaffRole::AssociateDentist->value,
            DentalStaffRole::Hygienist->value,
            DentalStaffRole::DentalAssistant->value,
        ], true)) {
            return in_array($feature, self::CLINICAL_STAFF_ALLOWED, true);
        }

        return false;
    }

    public static function canPrescribe(User $user): bool
    {
        if (! $user->isSubUser()) {
            return true;
        }

        return $user->sub_user_role === DentalStaffRole::AssociateDentist->value;
    }

    /** @return array<int, string> */
    public static function features(): array
    {
        return array_values(array_unique(array_merge(
            self::ALWAYS_ALLOWED,
            self::RECEPTIONIST_ALLOWED,
            self::CLINICAL_STAFF_ALLOWED,
            self::OWNER_ONLY,
        )));
    }
}
