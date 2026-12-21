<?php

namespace App\Actions\Order;

use App\Enum\Order\PaymentStatusEnum;
use App\Models\Order;
use App\Repositories\Contracts\OrderContract;
use Illuminate\Support\Facades\DB;

class UpdateOrderPaymentStatusAction
{
    public function __construct(protected OrderContract $orderRepository)
    {
    }

    public function handle(Order $order, PaymentStatusEnum $paymentStatus): Order
    {
        return DB::transaction(function () use ($order, $paymentStatus): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $updatedOrder = $this->orderRepository->updatePaymentStatus($lockedOrder, $paymentStatus);

            return $updatedOrder->fresh(['user', 'orderItems.item']);
        });
    }
}
