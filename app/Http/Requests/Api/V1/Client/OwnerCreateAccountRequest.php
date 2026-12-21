<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\IdentityTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @bodyParam name string required The property owner full name. Example: Mohamed Ali
 * @bodyParam mobile string required The owner direct mobile number. Example: 01012345678
 * @bodyParam country_code string required The mobile country code. Example: +20
 * @bodyParam whatsapp string required The owner WhatsApp number. Example: 01012345678
 * @bodyParam whatsapp_country_code string required The WhatsApp country code. Example: +20
 * @bodyParam email string optional Contact email. Example: owner@example.com
 * @bodyParam identity_type string required Either national_id or passport. Example: national_id
 * @bodyParam identity_front file required_if:identity_type,national_id Front image/pdf of national ID (max 5MB).
 * @bodyParam identity_back file required_if:identity_type,national_id Back image/pdf of national ID (max 5MB).
 * @bodyParam passport file required_if:identity_type,passport Image/pdf of passport (max 5MB).
 */
class OwnerCreateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:190'],
            'mobile' => ['required', 'string', 'max:20', 'unique:owners,mobile'],
            'country_code' => ['required', 'string', 'max:10'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'whatsapp_country_code' => ['required', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:255'],

            'identity_type' => ['required', Rule::enum(IdentityTypeEnum::class)],
            'identity_front' => [
                'required_if:identity_type,' . IdentityTypeEnum::NATIONAL_ID->value,
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
            'identity_back' => [
                'required_if:identity_type,' . IdentityTypeEnum::NATIONAL_ID->value,
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
            'passport' => [
                'required_if:identity_type,' . IdentityTypeEnum::PASSPORT->value,
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('Name'),
            'mobile' => __('Mobile'),
            'country_code' => __('Country Code'),
            'whatsapp' => __('WhatsApp'),
            'whatsapp_country_code' => __('WhatsApp Country Code'),
            'email' => __('E-Mail'),
            'identity_type' => __('Identity Type'),
            'identity_front' => __('Identity Front'),
            'identity_back' => __('Identity Back'),
            'passport' => __('Passport'),
        ];
    }
}
