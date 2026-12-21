<?php

namespace App\Enum;

enum PublicIdentityTypeEnum: string
{
    case REAL = 'real';
    case BRAND = 'brand';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
