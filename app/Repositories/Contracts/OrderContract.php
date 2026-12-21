<?php

namespace App\Repositories\Contracts;

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use App\Models\Order;

interface OrderContract extends BaseContract
{
    public function updateStatus(Order $order, OrderStatusEnum $status): Order;

    public function updatePaymentStatus(Order $order, PaymentStatusEnum $paymentStatus): Order;
}
