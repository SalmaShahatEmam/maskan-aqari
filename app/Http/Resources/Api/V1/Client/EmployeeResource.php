<?php

namespace App\Http\Resources\Api\V1\Client;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'company_id' => $this->company_id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'country_code' => $this->country_code,
            'whatsapp' => $this->whatsapp,
            'whatsapp_country_code' => $this->whatsapp_country_code,
            'role' => $this->role_slug,
            'status' => $this->status,
            'is_active' => (bool) $this->is_active,
            'temporary_password' => $this->when(
                ! empty($this->temporary_password),
                $this->temporary_password
            ),
            'invitation_sent_at' => $this->invitation_sent_at?->toISOString(),
            'whatsapp_invitation' => $this->when(
                !is_null($this->whatsapp_invitation),
                fn () => $this->whatsapp_invitation
            ),
            'properties_count' => $this->whenCounted('properties'),
            'user' => new UserClientResource($this->whenLoaded('user')),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
