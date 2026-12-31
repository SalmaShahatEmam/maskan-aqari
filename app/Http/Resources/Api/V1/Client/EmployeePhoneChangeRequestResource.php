<?php

namespace App\Http\Resources\Api\V1\Client;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeePhoneChangeRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'company_id' => $this->company_id,
            'old_mobile' => $this->old_mobile,
            'old_country_code' => $this->old_country_code,
            'new_mobile' => $this->new_mobile,
            'new_country_code' => $this->new_country_code,
            'new_whatsapp' => $this->new_whatsapp,
            'new_whatsapp_country_code' => $this->new_whatsapp_country_code,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'requested_by' => new UserClientResource($this->whenLoaded('requester')),
            'reviewed_by' => new UserClientResource($this->whenLoaded('reviewer')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
