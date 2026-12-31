<?php

namespace App\Enums\Dental;

enum DentalStaffRole: string
{
    case Owner = 'owner';
    case AssociateDentist = 'associate_dentist';
    case Hygienist = 'hygienist';
    case DentalAssistant = 'dental_assistant';
    case Receptionist = 'receptionist';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<int, string> */
    public static function staffCreatableValues(): array
    {
        return [
            self::Receptionist->value,
            self::AssociateDentist->value,
            self::Hygienist->value,
            self::DentalAssistant->value,
        ];
    }

    public static function isProvider(string $role): bool
    {
        return in_array($role, [
            self::Owner->value,
            self::AssociateDentist->value,
            self::Hygienist->value,
        ], true);
    }
}
