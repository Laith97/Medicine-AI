<?php

namespace App\Enums\Dental;

enum DentalPaymentEntryType: string
{
    case Payment = 'payment';
    case Refund = 'refund';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
