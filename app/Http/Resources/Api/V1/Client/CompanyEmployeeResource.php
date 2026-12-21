<?php

namespace App\Http\Resources\Api\V1\Client;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyEmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'name' => $this->name,
            'mobile' => $this->mobile,
            'country_code' => $this->country_code,
            'iso_code' => $this->iso_code,
            'email' => $this->email,
            'type' => $this->type,
            'status' => $this->status,
            'is_active' => (bool) $this->is_active,
            'avatar' => $this->avatar,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn ($role) => [
                'id' => $role->id,
                'slug' => $role->slug,
                'name' => $role->name,
            ])),
            'verification_code' => $this->when(
                $this->OTP != null && config('global.return_otp_in_response'),
                $this->OTP
            ),
            'created_at' => $this->created_at,
        ];
    }
}
