<?php

namespace App\Http\Requests\Api\V1\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string', 'max:1000'],
            'description.ar' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];

        if ($this->getMethod() === 'POST') {
            return $this->postRules($rules);
        }

        return $this->putPatchRules($rules);
    }

    private function postRules(array $rules): array
    {
        $rules['name'] = ['required', 'array'];
        $rules['name.en'] = ['required', 'string', 'min:2', 'max:150'];
        $rules['name.ar'] = ['required', 'string', 'min:2', 'max:150'];
        $rules['price'] = ['required', 'numeric', 'min:0.01', 'max:999999999.99'];

        return $rules;
    }

    private function putPatchRules(array $rules): array
    {
        $rules['name'] = ['sometimes', 'array'];
        $rules['name.en'] = ['sometimes', 'required', 'string', 'min:2', 'max:150'];
        $rules['name.ar'] = ['sometimes', 'required', 'string', 'min:2', 'max:150'];
        $rules['price'] = ['sometimes', 'required', 'numeric', 'min:0.01', 'max:999999999.99'];

        return $rules;
    }
}
