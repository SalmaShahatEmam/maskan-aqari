<?php

namespace App\Enum;

enum AvailabilityTypeEnum: string
{
    case AVAILABLE_NOW = 'available_now';
    case AVAILABLE_LATER = 'available_later';
    case UNAVAILABLE = 'unavailable';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
