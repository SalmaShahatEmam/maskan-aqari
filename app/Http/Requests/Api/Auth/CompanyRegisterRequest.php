<?php

namespace App\Http\Requests\Api\Auth;

use App\Enum\UserTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CompanyRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => UserTypeEnum::COMPANY_OWNER,
        ]);
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'min:2', 'max:190'],
            'name' => ['nullable', 'string', 'min:2', 'max:190'],
            'mobile' => ['required', 'string', 'max:20', 'unique:users,mobile'],
            'country_code' => ['required', 'string', 'max:10'],
            'iso_code' => ['nullable', 'string', 'max:10'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'whatsapp_country_code' => ['required', 'string', 'max:10'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'address' => ['required', 'string', 'max:255'],
            'commercial_register' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
            'tax_card' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
            'identity_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'password' => ['required', 'confirmed', Password::default()],
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name' => __('Company Name'),
            'name' => __('Name'),
            'mobile' => __('Mobile'),
            'country_code' => __('Country Code'),
            'whatsapp' => __('WhatsApp'),
            'whatsapp_country_code' => __('WhatsApp Country Code'),
            'email' => __('E-Mail'),
            'city_id' => __('City'),
            'location_id' => __('Location'),
            'address' => __('Address'),
            'commercial_register' => __('Commercial Register'),
            'tax_card' => __('Tax Card'),
            'identity_proof' => __('Identity Proof'),
            'logo' => __('Logo'),
            'password' => __('Password'),
            'password_confirmation' => __('Password Confirmation'),
        ];
    }
}
