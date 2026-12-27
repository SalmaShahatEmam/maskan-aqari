<?php

namespace App\Http\Requests\Api\V1\Client;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isStore = $this->isMethod('post');
        $employee = $this->route('employee');
        $employeeId = $employee?->id;
        $userId = $employee?->user_id;
        $requiredOrSometimes = $isStore ? 'required' : 'sometimes';

        return [
            'name' => [$requiredOrSometimes, 'string', 'min:2', 'max:190'],
            'email' => [
                $requiredOrSometimes,
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
                Rule::unique('employees', 'email')->ignore($employeeId),
            ],
            'mobile' => [
                $requiredOrSometimes,
                'string',
                'max:20',
                Rule::unique('users', 'mobile')->ignore($userId),
                Rule::unique('employees', 'mobile')->ignore($employeeId),
            ],
            'country_code' => [$requiredOrSometimes, 'string', 'max:10'],
            'whatsapp' => [$requiredOrSometimes, 'string', 'max:20'],
            'whatsapp_country_code' => [$requiredOrSometimes, 'string', 'max:10'],
            'role' => [
                $requiredOrSometimes,
                'string',
                Rule::in([Role::ROLE_COMPANY_MANAGER, Role::ROLE_COMPANY_EMPLOYEE]),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('Name'),
            'email' => __('E-Mail'),
            'mobile' => __('Mobile'),
            'country_code' => __('Country Code'),
            'whatsapp' => __('WhatsApp'),
            'whatsapp_country_code' => __('WhatsApp Country Code'),
            'role' => __('Role'),
        ];
    }
}
