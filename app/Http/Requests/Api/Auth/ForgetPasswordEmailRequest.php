<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @bodyParam email string required The E-Mail Address of the user. Example: user@example.com
 */
class ForgetPasswordEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'exists:users,email,deleted_at,NULL'],
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => __('E-Mail'),
        ];
    }
}
