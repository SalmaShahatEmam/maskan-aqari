<?php

namespace App\Enum;

enum PropertyTypeEnum: string
{
    case APARTMENT = 'apartment';
    case VILLA = 'villa';
    case DUPLEX = 'duplex';
    case PENTHOUSE = 'penthouse';
    case STUDIO = 'studio';
    case COMMERCIAL = 'commercial';
    case OFFICE = 'office';
    case CLINIC = 'clinic';
    case CHALET = 'chalet';
    case OTHER = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
