<?php

namespace App\Http\Resources\Api\V1\Client;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\FinishingTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\PropertyTypeEnum;
use App\Http\Resources\Api\V1\Dashboard\CityResource;
use App\Http\Resources\Api\V1\Dashboard\LocationResource;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Owner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'publisher_type' => class_basename($this->publisher_type),
            'publisher_id' => $this->publisher_id,
            'publisher' => $this->whenLoaded('publisher', function () {
                return match (true) {
                    $this->publisher instanceof Company => new CompanyResource($this->publisher),
                    $this->publisher instanceof Broker => new BrokerResource($this->publisher),
                    $this->publisher instanceof Owner => new OwnerResource($this->publisher),
                    default => null,
                };
            }),
            'created_by' => $this->created_by,
            'employee_id' => $this->employee_id,
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'title' => $this->title,
            'property_type' => $this->property_type instanceof PropertyTypeEnum
                ? $this->property_type->value
                : $this->property_type,
            'description' => $this->description,
            'city' => new CityResource($this->whenLoaded('city')),
            'location' => new LocationResource($this->whenLoaded('location')),
            'compound_name' => $this->compound_name,
            'district' => $this->district,
            'building_number' => $this->building_number,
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
}
