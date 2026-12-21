<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Enum\UserTypeEnum;
use Illuminate\Foundation\Http\FormRequest;

class CreateCompanyEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->type === UserTypeEnum::COMPANY_OWNER
            && !is_null($user->company_id);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:190'],
            'mobile' => ['required', 'string', 'max:20', 'unique:users,mobile'],
            'country_code' => ['required', 'string', 'max:10'],
            'iso_code' => ['nullable', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('Name'),
            'mobile' => __('Mobile'),
            'country_code' => __('Country Code'),
            'email' => __('E-Mail'),
        ];
    }
}
