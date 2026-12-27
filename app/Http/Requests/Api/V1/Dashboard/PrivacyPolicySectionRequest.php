<?php

namespace App\Http\Requests\Api\V1\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @bodyParam title object required Bilingual section title.
 * @bodyParam title.en string required English title. Example: 1. Introduction
 * @bodyParam title.ar string required Arabic title. Example: 1. مقدمة
 * @bodyParam content object required Bilingual section body.
 * @bodyParam content.en string required English content. Example: We value the privacy of your company and client data.
 * @bodyParam content.ar string required Arabic content. Example: نولي خصوصية بيانات منشأتك وعملائك أقصى درجات الاهتمام.
 * @bodyParam icon string optional Icon identifier. Example: file_text
 * @bodyParam sort_order integer optional Display order (ascending). Example: 1
 * @bodyParam is_active boolean optional Whether the section is active. Example: true
 */
class PrivacyPolicySectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'title' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'array']),
            'title.en' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:255']),
            'title.ar' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:255']),
            'content' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'array']),
            'content.en' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:10000']),
            'content.ar' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:10000']),
            'icon' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => __('Title'),
            'title.en' => __('English Title'),
            'title.ar' => __('Arabic Title'),
            'content' => __('Content'),
            'content.en' => __('English Content'),
            'content.ar' => __('Arabic Content'),
            'icon' => __('Icon'),
            'sort_order' => __('Sort Order'),
            'is_active' => __('Is Active'),
        ];
    }
}
