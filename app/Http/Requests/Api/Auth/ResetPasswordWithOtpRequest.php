<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * @bodyParam email string required The E-Mail Address of the user. Example: user@example.com
 * @bodyParam reset_token string required The single-use reset token returned by verify-otp. Example: 64-character-random-token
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
            'email' => ['required', 'email'],
            'reset_token' => ['required', 'string'],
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
            'reset_token' => __('Reset Token'),
            'password' => __('Password'),
            'password_confirmation' => __('Password Confirmation'),
        ];
    }
}
