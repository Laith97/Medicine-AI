<?php

namespace App\Enums\Dental;

enum DentalSpecialtySlug: string
{
    case Dental = 'dental';
    case Dentistry = 'dentistry';
    case Dentist = 'dentist';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
