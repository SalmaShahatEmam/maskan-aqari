<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\Transaction\PaymobPaymentMethodEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'provider' => [
                'required',
                'string',
                Rule::in(['paymob']),
            ],
            'payment_method' => [
                'required',
                'string',
                Rule::in([
                    PaymobPaymentMethodEnum::CARD->value,
                    PaymobPaymentMethodEnum::WALLET->value,
                ]),
            ],
            'payment_option' => [
                'nullable',
                'string',
                'max:50',
                Rule::in([
                    'visa_mastercard',
                    'meeza',
                    'vodafone_cash',
                    'orange_cash',
                    'etisalat_cash',
                    'we_pay',
                ]),
            ],
        ];
    }
}
