<?php

namespace App\Enums\Dental;

enum DentalTreatmentPlanStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Declined = 'declined';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
