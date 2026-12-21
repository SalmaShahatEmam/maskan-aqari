<?php

namespace App\Enum\Transaction;

use App\Traits\EnumHelpers;

enum PaymobPaymentMethodEnum: string
{
    use EnumHelpers;

    case CARD = 'card';
    case WALLET = 'wallet';
    case KIOSK = 'kiosk';
}
