<?php

namespace App\Http\Requests\Api\Auth;

use App\Models\AuthenticatableOtp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @bodyParam email string required The E-Mail Address of the user. Example: user@example.com
 * @bodyParam code string required The OTP sent to the user. Example: 123456
 * @bodyParam purpose string optional The OTP purpose (`email_verification` or `password_reset`). Example: password_reset
 */
class VerifyOTPRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'min:4'],
            'purpose' => [
                'nullable',
                'string',
                Rule::in([
                    AuthenticatableOtp::PURPOSE_EMAIL_VERIFICATION,
                    AuthenticatableOtp::PURPOSE_PASSWORD_RESET,
                ]),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => __('E-Mail'),
            'code' => __('OTP Code'),
            'purpose' => __('OTP Purpose'),
        ];
    }
}
