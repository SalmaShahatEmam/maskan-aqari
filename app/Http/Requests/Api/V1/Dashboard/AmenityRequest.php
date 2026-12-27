<?php

namespace App\Http\Requests\Api\V1\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @bodyParam name object required Bilingual amenity name.
 * @bodyParam name.en string required English name. Example: Swimming Pool
 * @bodyParam name.ar string required Arabic name. Example: مسبح
 * @bodyParam icon string optional Icon identifier. Example: pool
 * @bodyParam is_active boolean optional Whether the amenity is active. Example: true
 */
class AmenityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'name' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'array']),
            'name.en' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:255']),
            'name.ar' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:255']),
            'icon' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('Name'),
            'name.en' => __('English Name'),
            'name.ar' => __('Arabic Name'),
            'icon' => __('Icon'),
            'is_active' => __('Is Active'),
        ];
    }
}
