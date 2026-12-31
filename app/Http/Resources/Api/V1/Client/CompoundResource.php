<?php

namespace App\Http\Resources\Api\V1\Client;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompoundResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'governorate_id' => $this->governorate_id,
            'city_id' => $this->city_id,
            'location_id' => $this->location_id,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
