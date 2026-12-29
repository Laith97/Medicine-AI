<?php

namespace App\Enums\Dental;

enum DentalLabOrderStatus: string
{
    case Sent = 'sent';
    case Received = 'received';
    case InProgress = 'in_progress';
    case Ready = 'ready';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
