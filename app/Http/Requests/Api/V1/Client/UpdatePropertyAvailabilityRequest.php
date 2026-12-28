<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\AvailabilityTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @bodyParam availability_type string required Property availability type: available_now, available_later, or unavailable. Example: available_later
 * @bodyParam available_from date required_if:availability_type,available_later Start date when the property becomes available. Example: 2027-01-01
 * @bodyParam available_to date optional End date of availability (must be after or equal to available_from). Example: 2027-06-30
 */
class UpdatePropertyAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'availability_type' => ['required', Rule::enum(AvailabilityTypeEnum::class)],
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
        ];
    }

    public function attributes(): array
    {
        return [
            'availability_type' => __('Availability Type'),
            'available_from' => __('Available From'),
            'available_to' => __('Available To'),
        ];
    }
}
