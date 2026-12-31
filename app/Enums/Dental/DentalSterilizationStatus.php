<?php

namespace App\Enums\Dental;

enum DentalSterilizationStatus: string
{
    case Passed = 'passed';
    case Failed = 'failed';
    case Quarantined = 'quarantined';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
