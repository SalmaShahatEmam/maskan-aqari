<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\FinishingTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\PropertyTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isStore = $this->isMethod('post');
        $requiredOrSometimes = $isStore ? 'required' : 'sometimes';

        return [
            // Step 1: Basic info
            'title' => [$requiredOrSometimes, 'string', 'min:3', 'max:255'],
            'property_code' => ['nullable', 'string', 'max:100'],
            'property_type' => [$requiredOrSometimes, Rule::enum(PropertyTypeEnum::class)],
            'description' => ['nullable', 'string', 'max:5000'],

            // Step 2: Location
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'compound_id' => ['nullable', 'integer', 'exists:compounds,id'],
            'compound_name' => ['nullable', 'string', 'max:190'],
            'district' => [$requiredOrSometimes, 'string', 'max:190'],
            'building_number' => ['nullable', 'string', 'max:100'],
            'door_password' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],

            // Step 2: Specs
            'area_size' => [$requiredOrSometimes, 'numeric', 'min:1'],
            'bedrooms' => [$requiredOrSometimes, 'integer', 'min:0', 'max:50'],
            'bathrooms' => [$requiredOrSometimes, 'integer', 'min:0', 'max:50'],
            'reception_rooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'floor' => ['nullable', 'integer', 'min:-5', 'max:200'],
            'finishing_type' => ['nullable', Rule::enum(FinishingTypeEnum::class)],

            // Step 2: Amenities
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'distinct', 'exists:amenities,id'],

            // Step 2: Availability
            'availability_type' => ['sometimes', Rule::enum(AvailabilityTypeEnum::class)],
            'available_from' => [
                'required_if:availability_type,' . AvailabilityTypeEnum::AVAILABLE_LATER->value,
                'nullable',
                'date',
            ],
            'available_to' => [
                'nullable',
                'date',
                'after_or_equal:available_from',
            ],

            // Step 3: Pricing & featuring
            'weekly_price' => ['nullable', 'numeric', 'min:0'],
            'monthly_price' => ['nullable', 'numeric', 'min:0'],
            'yearly_price' => ['nullable', 'numeric', 'min:0'],
            'commission' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'is_featured' => ['nullable', 'boolean'],

            // Status
            'status' => ['sometimes', Rule::enum(PropertyStatusEnum::class)],

            // Step 4: Media
            'cover' => [
                $isStore ? 'required' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
            'gallery' => ['nullable', 'array', 'max:10'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_gallery_ids' => ['nullable', 'array'],
            'remove_gallery_ids.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => __('Property Title'),
            'property_type' => __('Property Type'),
            'description' => __('Description'),
            'governorate_id' => __('Governorate'),
            'city_id' => __('City'),
            'location_id' => __('Location'),
            'compound_name' => __('Compound Name'),
            'district' => __('District'),
            'building_number' => __('Building Number'),
            'address' => __('Address'),
            'latitude' => __('Latitude'),
            'longitude' => __('Longitude'),
            'area_size' => __('Area Size'),
            'bedrooms' => __('Bedrooms'),
            'bathrooms' => __('Bathrooms'),
            'reception_rooms' => __('Reception Rooms'),
            'floor' => __('Floor'),
            'finishing_type' => __('Finishing Type'),
            'amenities' => __('Amenities'),
            'availability_type' => __('Availability Type'),
            'available_from' => __('Available From'),
            'available_to' => __('Available To'),
            'weekly_price' => __('Weekly Price'),
            'monthly_price' => __('Monthly Price'),
            'yearly_price' => __('Yearly Price'),
            'commission' => __('Commission'),
            'currency' => __('Currency'),
            'is_featured' => __('Featured'),
            'cover' => __('Cover Image'),
            'gallery' => __('Gallery Images'),
        ];
    }
}
