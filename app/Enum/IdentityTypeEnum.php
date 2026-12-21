<?php

namespace App\Enum;

enum IdentityTypeEnum: string
{
    case NATIONAL_ID = 'national_id';
    case PASSPORT = 'passport';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
