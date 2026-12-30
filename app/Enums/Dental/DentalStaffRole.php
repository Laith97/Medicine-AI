<?php

namespace App\Enums\Dental;

enum DentalStaffRole: string
{
    case Owner = 'owner';
    case Receptionist = 'receptionist';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
