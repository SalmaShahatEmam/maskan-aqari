<?php

namespace App\Repositories\Contracts;

use App\Enum\Order\PaymentStatusEnum;
use App\Models\Payment;

interface PaymentContract extends BaseContract
{
    public function findByProviderReference(string $providerReference): ?Payment;

    public function findByProviderOrderId(string $providerOrderId): ?Payment;

    public function updateStatus(Payment $payment, PaymentStatusEnum $status, array $attributes = []): Payment;
}
