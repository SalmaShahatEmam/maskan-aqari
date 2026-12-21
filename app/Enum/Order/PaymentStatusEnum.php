<?php

namespace App\Enum\Order;

use App\Traits\EnumHelpers;

enum PaymentStatusEnum: string
{
    use EnumHelpers;

    case PENDING = 'pending';
    case PAID = 'paid';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
    case REFUNDED = 'refunded';
}
