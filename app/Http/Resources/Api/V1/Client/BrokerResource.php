<?php

namespace App\Http\Resources\Api\V1\Client;

use App\Enum\IdentityTypeEnum;
use App\Enum\PublicIdentityTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrokerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $identityType = $this->identity_type instanceof IdentityTypeEnum
            ? $this->identity_type->value
            : $this->identity_type;

        $publicIdentityType = $this->public_identity_type instanceof PublicIdentityTypeEnum
            ? $this->public_identity_type->value
            : $this->public_identity_type;

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'mobile' => $this->mobile,
            'country_code' => $this->country_code,
            'whatsapp' => $this->whatsapp,
            'whatsapp_country_code' => $this->whatsapp_country_code,
            'email' => $this->email,
            'identity_type' => $identityType,
            'identity_front' => $this->when(
                $identityType === IdentityTypeEnum::NATIONAL_ID->value,
                fn () => $this->getFirstMediaUrl('identity_front') ?: null
            ),
            'identity_back' => $this->when(
                $identityType === IdentityTypeEnum::NATIONAL_ID->value,
                fn () => $this->getFirstMediaUrl('identity_back') ?: null
            ),
            'passport' => $this->when(
                $identityType === IdentityTypeEnum::PASSPORT->value,
                fn () => $this->getFirstMediaUrl('passport') ?: null
            ),
            'public_identity_type' => $publicIdentityType,
            'display_name' => $this->display_name,
            'public_name' => $publicIdentityType === PublicIdentityTypeEnum::BRAND->value
                ? $this->display_name
                : $this->name,
            'public_logo' => $this->getFirstMediaUrl('public_logo') ?: null,
            'approval_status' => $this->approval_status,
            'is_active' => (bool) $this->is_active,
            'user' => new UserClientResource($this->whenLoaded('user')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
