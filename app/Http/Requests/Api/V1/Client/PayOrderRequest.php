<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\Transaction\PaymentMethodsEnum;
use App\Enum\Transaction\PaymobPaymentMethodEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method' => [
                'required',
                'string',
                Rule::in([
                    PaymentMethodsEnum::CASH,
                    PaymentMethodsEnum::ONLINE,
                    PaymentMethodsEnum::PAYMOB,
                    PaymentMethodsEnum::PAY_ORDER,
                ]),
            ],
            'paymob_method' => [
                'required_if:payment_method,' . PaymentMethodsEnum::ONLINE . ',' . PaymentMethodsEnum::PAYMOB,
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
