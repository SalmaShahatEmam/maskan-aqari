<?php

namespace App\Enum;

enum FinishingTypeEnum: string
{
    case UNFINISHED = 'unfinished';
    case SEMI_FINISHED = 'semi_finished';
    case FULLY_FINISHED = 'fully_finished';
    case SUPER_LUX = 'super_lux';
    case ULTRA_SUPER_LUX = 'ultra_super_lux';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
