<?php

namespace App\Http\Resources\Api\V1\Dashboard;

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray($request): array
    {
        $status = $this->status instanceof OrderStatusEnum
            ? $this->status->value
            : (string) ($this->status ?: OrderStatusEnum::WAITING_FOR_PAYMENT->value);

        $paymentStatus = $this->payment_status instanceof PaymentStatusEnum
            ? $this->payment_status->value
            : (string) $this->payment_status;

        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'mobile' => $this->user->mobile,
                ];
            }),
            'total_amount' => (int) ($this->total_amount ?: round(((float) $this->total_price) * 100)),
            'discount_amount' => (int) ($this->discount_amount ?? 0),
            'final_amount' => (int) ($this->final_amount ?: round(((float) $this->total_price) * 100)),
            'total_price' => (float) $this->total_price,
            'currency' => $this->currency ?: 'EGP',
            'status' => $status,
            'status_label' => __('messages.responses.order_status.' . $status),
            'payment_status' => $paymentStatus,
            'payment_status_label' => __('messages.responses.payment_status.' . $paymentStatus),
            'notes' => $this->notes,
            'order_items_count' => $this->whenCounted('orderItems'),
            'order_items' => OrderItemResource::collection($this->whenLoaded('orderItems')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
