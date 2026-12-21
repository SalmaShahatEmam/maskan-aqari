<?php

namespace App\Http\Resources\Api\V1\Dashboard;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'quantity' => (int) $this->quantity,
            'price' => (float) $this->price,
            'total_price' => (float) $this->total_price,
            'created_at' => $this->created_at,
        ];
    }
}
