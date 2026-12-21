<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\Transaction\PaymobPaymentMethodEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayOnlineOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'paymob_method' => [
                'nullable',
                'string',
                Rule::enum(PaymobPaymentMethodEnum::class),
            ],
            'wallet_number' => [
                'required_if:paymob_method,' . PaymobPaymentMethodEnum::WALLET->value,
                'nullable',
                'string',
                'regex:/^\+?[0-9]{10,15}$/',
            ],
        ];
    }
}
