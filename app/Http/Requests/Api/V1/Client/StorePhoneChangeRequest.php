<?php

namespace App\Http\Requests\Api\V1\Client;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @bodyParam new_mobile string required The requested new mobile number. Example: 01098765432
 * @bodyParam new_country_code string required The country code for the new mobile number. Example: +20
 * @bodyParam new_whatsapp string optional The requested new WhatsApp number. Example: 01098765432
 * @bodyParam new_whatsapp_country_code string optional The WhatsApp country code. Example: +20
 */
class StorePhoneChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_mobile' => ['required', 'string', 'max:20'],
            'new_country_code' => ['required', 'string', 'max:10'],
            'new_whatsapp' => ['nullable', 'string', 'max:20'],
            'new_whatsapp_country_code' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function attributes(): array
    {
        return [
            'new_mobile' => __('New Mobile'),
            'new_country_code' => __('New Country Code'),
            'new_whatsapp' => __('New WhatsApp'),
            'new_whatsapp_country_code' => __('New WhatsApp Country Code'),
        ];
    }
}
