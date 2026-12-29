<?php

namespace App\Http\Requests\Api\V1\Client;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @bodyParam name string optional Company or institution name. Example: Al Noor Real Estate
 * @bodyParam email string optional Company email address. Example: info@alnoor.com
 * @bodyParam mobile string optional Direct mobile number. Example: 01012345678
 * @bodyParam country_code string optional Mobile country code. Example: +20
 * @bodyParam iso_code string optional Country ISO code. Example: EG
 * @bodyParam whatsapp string optional WhatsApp number. Example: 01012345678
 * @bodyParam whatsapp_country_code string optional WhatsApp country code. Example: +20
 * @bodyParam city_id integer optional City ID. Example: 1
 * @bodyParam location_id integer optional Location/area ID. Example: 3
 * @bodyParam address string optional Company headquarters address. Example: Nasr City, Cairo
 * @bodyParam logo file optional Company logo image (jpg,jpeg,png,webp, max 5MB).
 */
class UpdateCompanyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();
        $companyId = $user?->company_id ?? $user?->ownedCompany()->value('id');

        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:190'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'mobile' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('companies', 'mobile')->ignore($companyId),
            ],
            'country_code' => ['sometimes', 'string', 'max:10'],
            'iso_code' => ['sometimes', 'nullable', 'string', 'max:10'],
            'whatsapp' => ['sometimes', 'string', 'max:20'],
            'whatsapp_country_code' => ['sometimes', 'string', 'max:10'],
            'city_id' => ['sometimes', 'nullable', 'integer', 'exists:cities,id'],
            'location_id' => ['sometimes', 'nullable', 'integer', 'exists:locations,id'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'logo' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('Company Name'),
            'email' => __('E-Mail'),
            'mobile' => __('Mobile'),
            'country_code' => __('Country Code'),
            'iso_code' => __('ISO Code'),
            'whatsapp' => __('WhatsApp'),
            'whatsapp_country_code' => __('WhatsApp Country Code'),
            'city_id' => __('City'),
            'location_id' => __('Location'),
            'address' => __('Address'),
            'logo' => __('Logo'),
        ];
    }
}
