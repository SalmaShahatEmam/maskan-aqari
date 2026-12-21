<?php

namespace App\Http\Resources\Api\V1\Client;

use App\Enum\UserTypeEnum;
use App\Http\Resources\Api\V1\Dashboard\CityResource;
use App\Http\Resources\Api\V1\Dashboard\LocationResource;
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
        $data = parent::toArray($request);

        return array_merge($data, [
            'is_verified' => !is_null($this->email_verified_at),
            'city' => new CityResource($this->whenLoaded('city')),
            'location' => new LocationResource($this->whenLoaded('location')),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'broker' => new BrokerResource($this->whenLoaded('broker')),
            'owner' => new OwnerResource($this->whenLoaded('owner')),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn ($role) => [
                'id' => $role->id,
                'slug' => $role->slug,
                'name' => $role->name,
            ])),
            'verification_code' => $this->when(
                $this->OTP != null && config('global.return_otp_in_response'),
                $this->OTP
            ),
        ]);
    }
}
