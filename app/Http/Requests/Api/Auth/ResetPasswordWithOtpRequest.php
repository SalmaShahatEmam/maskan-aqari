<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * @bodyParam email string required The E-Mail Address of the user. Example: user@example.com
 * @bodyParam code string required The 6-digit OTP sent to the user email. Example: 123456
 * @bodyParam password string required The new password (more than 8 characters, with letters, numbers, and symbols). Example: NewPass@123
 * @bodyParam password_confirmation string required The new password confirmation. Example: NewPass@123
 */
class ResetPasswordWithOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'exists:users,email,deleted_at,NULL'],
            'code' => ['required', 'string', 'digits:6'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(9)->letters()->numbers()->symbols(),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => __('E-Mail'),
            'code' => __('OTP Code'),
            'password' => __('Password'),
            'password_confirmation' => __('Password Confirmation'),
        ];
    }
}
