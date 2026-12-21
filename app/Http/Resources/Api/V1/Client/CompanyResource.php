<?php

namespace App\Http\Resources\Api\V1\Client;

use App\Enum\IdentityTypeEnum;
use App\Http\Resources\Api\V1\Dashboard\CityResource;
use App\Http\Resources\Api\V1\Dashboard\LocationResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $identityType = $this->identity_type instanceof IdentityTypeEnum
            ? $this->identity_type->value
            : $this->identity_type;

        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'mobile' => $this->mobile,
            'country_code' => $this->country_code,
            'iso_code' => $this->iso_code,
            'whatsapp' => $this->whatsapp,
            'whatsapp_country_code' => $this->whatsapp_country_code,
            'email' => $this->email,
            'address' => $this->address,
            'identity_type' => $identityType,
            'identity_front' => $this->when(
                $identityType === IdentityTypeEnum::NATIONAL_ID->value,
                fn () => $this->identity_front_url
            ),
            'identity_back' => $this->when(
                $identityType === IdentityTypeEnum::NATIONAL_ID->value,
                fn () => $this->identity_back_url
            ),
            'passport' => $this->when(
                $identityType === IdentityTypeEnum::PASSPORT->value,
                fn () => $this->passport_url
            ),
            'approval_status' => $this->approval_status,
            'is_active' => (bool) $this->is_active,
            'logo' => $this->logo_url,
            'commercial_register' => $this->commercial_register_url,
            'tax_card' => $this->tax_card_url,
            'identity_proof' => $this->identity_proof_url,
            'owner' => new UserClientResource($this->whenLoaded('owner')),
            'city' => new CityResource($this->whenLoaded('city')),
            'location' => new LocationResource($this->whenLoaded('location')),
            'created_at' => $this->created_at,
        ];
    }
}
