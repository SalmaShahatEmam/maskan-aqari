<?php

namespace App\Http\Requests\Api\Auth;

use App\Enum\UserTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ActivateCompanyEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mobile' => [
                'required',
                'string',
                Rule::exists('users', 'mobile')->where('type', UserTypeEnum::COMPANY_EMPLOYEE),
            ],
            'code' => ['required', 'string', 'min:4'],
            'password' => ['required', 'confirmed', Password::default()],
        ];
    }

    public function attributes(): array
    {
        return [
            'mobile' => __('Mobile'),
            'code' => __('OTP Code'),
            'password' => __('Password'),
            'password_confirmation' => __('Password Confirmation'),
        ];
    }
}
