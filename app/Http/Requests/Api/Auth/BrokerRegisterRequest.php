<?php

namespace App\Http\Requests\Api\Auth;

use App\Enum\UserTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class BrokerRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => UserTypeEnum::BROKER,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:190'],
            'mobile' => ['required', 'string', 'max:20', 'unique:users,mobile'],
            'country_code' => ['required', 'string', 'max:10'],
            'iso_code' => ['nullable', 'string', 'max:10'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'whatsapp_country_code' => ['required', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],

            'identity_type' => ['required', 'in:national_id,passport'],
            'identity_front' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
            'identity_back' => ['required_if:identity_type,national_id', 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],

            'public_identity_type' => ['required', 'in:real,brand'],
            'display_name' => ['required_if:public_identity_type,brand', 'nullable', 'string', 'min:2', 'max:190'],
            'public_logo' => ['required_if:public_identity_type,brand', 'nullable', 'file', 'mimes:jpg,jpeg,png,svg,webp', 'max:5120'],
            'image' => ['required_if:public_identity_type,real', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            'city_id' => ['nullable', 'exists:cities,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::default()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('Name'),
            'mobile' => __('Mobile'),
            'country_code' => __('Country Code'),
            'whatsapp' => __('WhatsApp'),
            'whatsapp_country_code' => __('WhatsApp Country Code'),
            'email' => __('E-Mail'),
            'identity_type' => __('Identity Type'),
            'identity_front' => __('Identity Front'),
            'identity_back' => __('Identity Back'),
            'public_identity_type' => __('Public Identity Type'),
            'display_name' => __('Display Name'),
            'public_logo' => __('Public Logo'),
            'image' => __('Image'),
            'city_id' => __('City'),
            'location_id' => __('Location'),
            'address' => __('Address'),
            'password' => __('Password'),
            'password_confirmation' => __('Password Confirmation'),
        ];
    }
}
