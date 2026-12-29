<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\IdentityTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @bodyParam commercial_register file optional Valid commercial register (jpg,jpeg,png,webp,pdf, max 10MB).
 * @bodyParam tax_card file optional Valid tax card (jpg,jpeg,png,webp,pdf, max 10MB).
 * @bodyParam identity_type string optional Representative identity type: national_id or passport. Example: national_id
 * @bodyParam identity_front file required_if:identity_type,national_id Front image/pdf of national ID (max 5MB).
 * @bodyParam identity_back file required_if:identity_type,national_id Back image/pdf of national ID (max 5MB).
 * @bodyParam passport file required_if:identity_type,passport Image/pdf of passport (max 5MB).
 * @bodyParam identity_proof file optional Additional identity proof document (jpg,jpeg,png,webp,pdf, max 10MB).
 */
class UpdateCompanyDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'commercial_register' => ['sometimes', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'tax_card' => ['sometimes', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'identity_type' => ['sometimes', 'nullable', Rule::enum(IdentityTypeEnum::class)],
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
            'identity_proof' => ['sometimes', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'commercial_register' => __('Commercial Register'),
            'tax_card' => __('Tax Card'),
            'identity_type' => __('Identity Type'),
            'identity_front' => __('Identity Front'),
            'identity_back' => __('Identity Back'),
            'passport' => __('Passport'),
            'identity_proof' => __('Identity Proof'),
        ];
    }
}
