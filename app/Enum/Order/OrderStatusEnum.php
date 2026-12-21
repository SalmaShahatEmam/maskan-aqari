<?php

namespace App\Enum\Order;

use App\Traits\EnumHelpers;

enum OrderStatusEnum: string
{
    use EnumHelpers;

    case WAITING_FOR_PAYMENT = 'waiting_for_payment';
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';
}
