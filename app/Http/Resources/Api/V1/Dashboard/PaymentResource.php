<?php

namespace App\Http\Resources\Api\V1\Dashboard;

use App\Enum\Order\PaymentStatusEnum;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray($request): array
    {
        $status = $this->status instanceof PaymentStatusEnum
            ? $this->status->value
            : (string) $this->status;

        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'user_id' => $this->user_id,
            'provider' => $this->provider,
            'payment_method' => $this->payment_method,
            'payment_option' => $this->payment_option,
            'amount' => (int) $this->amount,
            'currency' => $this->currency,
            'status' => $status,
            'status_label' => __('messages.responses.payment_status.' . $status),
            'provider_reference' => $this->provider_reference,
            'provider_intention_id' => $this->provider_intention_id,
            'provider_order_id' => $this->provider_order_id,
            'provider_transaction_id' => $this->provider_transaction_id,
            'checkout_url' => $this->checkout_url,
            'paid_at' => $this->paid_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
