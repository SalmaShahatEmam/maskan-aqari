<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\IdentityTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @bodyParam name string required Company or institution name. Example: Al Noor Real Estate
 * @bodyParam mobile string required Direct mobile number. Example: 01012345678
 * @bodyParam country_code string required Mobile country code. Example: +20
 * @bodyParam whatsapp string required WhatsApp number. Example: 01012345678
 * @bodyParam whatsapp_country_code string required WhatsApp country code. Example: +20
 * @bodyParam address string optional Company headquarters address. Example: Nasr City, Cairo
 * @bodyParam commercial_register file optional Valid commercial register (jpg,jpeg,png,webp,pdf, max 10MB).
 * @bodyParam tax_card file optional Valid tax card (jpg,jpeg,png,webp,pdf, max 10MB).
 * @bodyParam identity_type string optional Representative identity type: national_id or passport. Required when neither commercial_register nor tax_card is provided. Example: national_id
 * @bodyParam identity_front file required_if:identity_type,national_id Front image/pdf of national ID (max 5MB).
 * @bodyParam identity_back file required_if:identity_type,national_id Back image/pdf of national ID (max 5MB).
 * @bodyParam passport file required_if:identity_type,passport Image/pdf of passport (max 5MB).
 */
class CompanyCreateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:190'],
            'mobile' => ['required', 'string', 'max:20', 'unique:companies,mobile'],
            'country_code' => ['required', 'string', 'max:10'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'whatsapp_country_code' => ['required', 'string', 'max:10'],
            'address' => ['nullable', 'string', 'max:255'],

            'commercial_register' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'tax_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],

            'identity_type' => [
                'required_without_all:commercial_register,tax_card',
                'nullable',
                Rule::enum(IdentityTypeEnum::class),
            ],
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

    public function messages(): array
    {
        return [
            'identity_type.required_without_all' => __('Identity proof is required when neither commercial register nor tax card is provided'),
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('Company Name'),
            'mobile' => __('Mobile'),
            'country_code' => __('Country Code'),
            'whatsapp' => __('WhatsApp'),
            'whatsapp_country_code' => __('WhatsApp Country Code'),
            'address' => __('Address'),
            'commercial_register' => __('Commercial Register'),
            'tax_card' => __('Tax Card'),
            'identity_type' => __('Identity Type'),
            'identity_front' => __('Identity Front'),
            'identity_back' => __('Identity Back'),
            'passport' => __('Passport'),
        ];
    }
}
