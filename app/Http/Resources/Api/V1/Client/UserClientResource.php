<?php

namespace App\Http\Resources\Api\V1\Client;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserClientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'type' => $this->type,
            'company_id' => $this->company_id,
            'status' => $this->status,
            'is_active' => (bool) $this->is_active,
            'is_verified' => !is_null($this->email_verified_at),
            'is_profile_completed' => $this->isProfileCompleted(),
            'access_token' => $this->when(!is_null($this->access_token), $this->access_token),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(function ($role) {
                $name = is_string($role->name) ? json_decode($role->name, true) : $role->name;

                return [
                    'id' => $role->id,
                    'slug' => $role->slug,
                    'name' => is_array($name) ? ($name[app()->getLocale()] ?? $name['en'] ?? $role->name) : $role->name,
                ];
            })->values()),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'broker' => new BrokerResource($this->whenLoaded('broker')),
            'owner' => new OwnerResource($this->whenLoaded('owner')),
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'verification_code' => $this->when(
                $this->OTP != null && config('global.return_otp_in_response'),
                $this->OTP
            ),
        ];
    }
}
