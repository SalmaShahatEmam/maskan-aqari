<?php

namespace App\Http\Requests\Api\V1\Client;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @bodyParam action string required Either approve or reject. Example: approve
 * @bodyParam rejection_reason string required_if:action,reject Reason when rejecting the request. Example: Number could not be verified.
 */
class ReviewPhoneChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(['approve', 'reject'])],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'action' => __('Action'),
            'rejection_reason' => __('Rejection Reason'),
        ];
    }
}
