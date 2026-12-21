<?php

namespace App\Http\Requests\Api\V1\Dashboard;

use App\Enum\Order\PaymentStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->getMethod() === 'POST') {
            return [
                'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
                'notes' => ['nullable', 'string', 'max:1000'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.item_id' => [
                    'required',
                    'integer',
                    'distinct',
                    Rule::exists('items', 'id')->where('is_active', true)->whereNull('deleted_at'),
                ],
                'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            ];
        }

        return [
            'payment_status' => ['sometimes', 'required', Rule::enum(PaymentStatusEnum::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
