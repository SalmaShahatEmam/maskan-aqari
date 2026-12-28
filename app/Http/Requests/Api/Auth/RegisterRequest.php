<?php

namespace App\Http\Requests\Api\Auth;

use App\Enum\UserTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * @bodyParam email string required The E-Mail Address of the user. Example: user@example.com
 * @bodyParam password string required The user password (more than 8 characters, with letters, numbers, and symbols). Example: Pass@1234
 * @bodyParam password_confirmation string required The password confirmation. Example: Pass@1234
 * @bodyParam type string required The user account type. Example: individual
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(9)->letters()->numbers()->symbols(),
            ],
            'type' => ['required', 'string', Rule::in(UserTypeEnum::appTypes())],
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => __('E-Mail'),
            'password' => __('Password'),
            'password_confirmation' => __('Password Confirmation'),
            'type' => __('Type'),
        ];
    }
}
