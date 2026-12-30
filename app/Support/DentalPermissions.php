<?php

namespace App\Support;

use App\Enums\Dental\DentalStaffRole;
use App\Models\User;

class DentalPermissions
{
    public const RECEPTIONIST_ALLOWED = [
        'dashboard', 'patients', 'appointments', 'finance', 'schedule', 'messages',
    ];

    public const OWNER_ONLY = [
        'clinical', 'settings', 'analytics', 'staff', 'schedule.manage',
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

        return $user->sub_user_role === DentalStaffRole::Receptionist->value
            && in_array($feature, self::RECEPTIONIST_ALLOWED, true);
    }

    /** @return array<int, string> */
    public static function features(): array
    {
        return array_values(array_unique(array_merge(
            self::ALWAYS_ALLOWED,
            self::RECEPTIONIST_ALLOWED,
            self::OWNER_ONLY,
        )));
    }
}
