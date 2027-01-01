<?php

namespace App\Http\Resources\Api\V1\Client;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\FinishingTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\PropertyTypeEnum;
use App\Enum\UserTypeEnum;
use App\Http\Resources\Api\V1\Dashboard\CityResource;
use App\Http\Resources\Api\V1\Dashboard\LocationResource;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Owner;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'publisher_type' => class_basename($this->publisher_type),
            'publisher_id' => $this->publisher_id,
            'source' => strtolower(class_basename((string) $this->publisher_type)),
            'source_label' => $this->resolveSourceLabel($request),
            'publisher_contact' => $this->whenLoaded('publisher', function () {
                if (! $this->publisher) {
                    return null;
                }

                return [
                    'name' => $this->publisher instanceof Broker
                        ? ($this->publisher->display_name ?: $this->publisher->name)
                        : $this->publisher->name,
                    'mobile' => $this->publisher->mobile,
                    'country_code' => $this->publisher->country_code,
                    'whatsapp' => $this->publisher->whatsapp,
                    'whatsapp_country_code' => $this->publisher->whatsapp_country_code,
                ];
            }),
            'publisher' => $this->whenLoaded('publisher', function () {
                return match (true) {
                    $this->publisher instanceof Company => new CompanyResource($this->publisher),
                    $this->publisher instanceof Broker => new BrokerResource($this->publisher),
                    $this->publisher instanceof Owner => new OwnerResource($this->publisher),
                    default => null,
                };
            }),
            'created_by' => $this->created_by,
            'is_mine' => $this->isMine($request),
            'added_by' => $this->whenLoaded('createdBy', fn () => $this->createdBy ? [
                'id' => $this->createdBy->id,
                'name' => $this->createdBy->name,
                'is_me' => $this->isMine($request),
            ] : null),
            'can_delete' => $this->canDelete($request),
            'employee_id' => $this->employee_id,
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'title' => $this->title,
            'property_code' => $this->property_code,
            'property_type' => $this->property_type instanceof PropertyTypeEnum
                ? $this->property_type->value
                : $this->property_type,
            'description' => $this->description,
            'governorate_id' => $this->governorate_id ?? $this->city?->governorate_id,
            'governorate' => $this->when(
                $this->relationLoaded('governorate') || ($this->relationLoaded('city') && $this->city?->relationLoaded('governorate')),
                function () {
                    $governorate = $this->governorate ?? $this->city?->governorate;

                    return $governorate ? new GovernorateResource($governorate) : null;
                }
            ),
            'city' => new CityResource($this->whenLoaded('city')),
            'location' => new LocationResource($this->whenLoaded('location')),
            'compound_id' => $this->compound_id,
            'compound' => new CompoundResource($this->whenLoaded('compound')),
            'compound_name' => $this->compound_name,
            'district' => $this->district,
            'building_number' => $this->building_number,
            'door_password' => $this->when(
                $this->canViewSensitiveFields($request),
                $this->door_password
            ),
            'address' => $this->address,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'area_size' => (float) $this->area_size,
            'bedrooms' => (int) $this->bedrooms,
            'bathrooms' => (int) $this->bathrooms,
            'reception_rooms' => $this->reception_rooms !== null ? (int) $this->reception_rooms : null,
            'floor' => $this->floor !== null ? (int) $this->floor : null,
            'finishing_type' => $this->finishing_type instanceof FinishingTypeEnum
                ? $this->finishing_type->value
                : $this->finishing_type,
            'amenities' => $this->whenLoaded('amenities', fn () => $this->amenities->map(fn ($amenity) => [
                'id' => $amenity->id,
                'name' => $amenity->name,
                'icon' => $amenity->icon,
            ])->values()),
            'availability_type' => $this->availability_type instanceof AvailabilityTypeEnum
                ? $this->availability_type->value
                : $this->availability_type,
            'available_from' => $this->available_from?->toDateString(),
            'available_to' => $this->available_to?->toDateString(),
            'weekly_price' => $this->weekly_price !== null ? (float) $this->weekly_price : null,
            'monthly_price' => $this->monthly_price !== null ? (float) $this->monthly_price : null,
            'yearly_price' => $this->yearly_price !== null ? (float) $this->yearly_price : null,
            'commission' => $this->commission !== null ? (float) $this->commission : null,
            'currency' => $this->currency,
            'is_featured' => (bool) $this->is_featured,
            'is_saved' => $this->isSavedByCurrentUser($request),
            'status' => $this->status instanceof PropertyStatusEnum
                ? $this->status->value
                : $this->status,
            'is_active' => (bool) $this->is_active,
            'cover' => $this->cover_url,
            'gallery' => $this->gallery_urls,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function resolveCurrentUser(Request $request): ?User
    {
        $user = $request->user('api') ?? auth('api')->user() ?? $request->user();

        return $user instanceof User ? $user : null;
    }

    private function isMine(Request $request): bool
    {
        $user = $this->resolveCurrentUser($request);

        if ($user === null) {
            return false;
        }

        if ($this->created_by !== null && (int) $this->created_by === (int) $user->id) {
            return true;
        }

        if (
            $user->type === UserTypeEnum::BROKER
            && in_array($this->publisher_type, [Broker::class, 'Broker'], true)
        ) {
            $brokerId = $user->broker()->value('id');

            return $brokerId !== null && (int) $this->publisher_id === (int) $brokerId;
        }

        if (
            $user->type === UserTypeEnum::OWNER
            && in_array($this->publisher_type, [Owner::class, 'Owner'], true)
        ) {
            $ownerId = $user->owner()->value('id');

            return $ownerId !== null && (int) $this->publisher_id === (int) $ownerId;
        }

        return false;
    }

    private function resolveSourceLabel(Request $request): string
    {
        $isAr = app()->getLocale() === 'ar';

        if ($this->isMine($request)) {
            return $isAr ? 'عقاري' : 'My Property';
        }

        return match (strtolower(class_basename((string) $this->publisher_type))) {
            'company' => $isAr ? 'شركة' : 'Company',
            'broker' => $isAr ? 'وسيط آخر' : 'Another Broker',
            'owner' => $isAr ? 'مالك' : 'Owner',
            default => (string) class_basename((string) $this->publisher_type),
        };
    }

    private function canDelete(Request $request): bool
    {
        $user = $this->resolveCurrentUser($request);

        if ($user === null) {
            return false;
        }

        $belongsToSameCompany = in_array($this->publisher_type, [Company::class, 'Company'], true)
            && $user->company_id !== null
            && (int) $this->publisher_id === (int) $user->company_id;

        if ($user->type === UserTypeEnum::COMPANY_EMPLOYEE) {
            if (!$belongsToSameCompany) {
                return false;
            }

            $user->loadMissing('roles');

            return $user->roles->contains('slug', Role::ROLE_COMPANY_MANAGER);
        }

        return $this->isMine($request)
            || ($user->type === UserTypeEnum::COMPANY_OWNER && $belongsToSameCompany);
    }

    private function canViewSensitiveFields(Request $request): bool
    {
        $user = $this->resolveCurrentUser($request);

        if ($user === null) {
            return false;
        }

        if ($user->type === UserTypeEnum::ADMIN || $this->isMine($request)) {
            return true;
        }

        if (
            in_array($user->type, UserTypeEnum::companyTypes(), true)
            && in_array($this->publisher_type, [Company::class, 'Company'], true)
        ) {
            $companyId = $user->company_id ?? $user->ownedCompany()->value('id');

            return $companyId !== null && (int) $this->publisher_id === (int) $companyId;
        }

        if (
            $user->type === UserTypeEnum::BROKER
            && in_array($this->publisher_type, [Broker::class, 'Broker'], true)
        ) {
            $brokerId = $user->broker()->value('id');

            return $brokerId !== null && (int) $this->publisher_id === (int) $brokerId;
        }

        if (
            $user->type === UserTypeEnum::OWNER
            && in_array($this->publisher_type, [Owner::class, 'Owner'], true)
        ) {
            $ownerId = $user->owner()->value('id');

            return $ownerId !== null && (int) $this->publisher_id === (int) $ownerId;
        }

        return false;
    }

    private function isSavedByCurrentUser(Request $request): bool
    {
        $user = $this->resolveCurrentUser($request);

        if ($user === null) {
            return false;
        }

        $cacheKey = '_saved_property_ids_' . $user->id;
        $savedIds = $request->attributes->get($cacheKey);

        if (! is_array($savedIds)) {
            $savedIds = DB::table('saved_properties')
                ->where('user_id', $user->id)
                ->pluck('property_id')
                ->map(fn ($id): int => (int) $id)
                ->flip()
                ->all();

            $request->attributes->set($cacheKey, $savedIds);
        }

        return isset($savedIds[(int) $this->id]);
    }
}
