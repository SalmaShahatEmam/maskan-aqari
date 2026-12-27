<?php

namespace App\Http\Requests\Api\V1\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @bodyParam question object required Bilingual FAQ question.
 * @bodyParam question.en string required English question. Example: How do I add a new property?
 * @bodyParam question.ar string required Arabic question. Example: إزاي أضيف عقار جديد؟
 * @bodyParam answer object required Bilingual FAQ answer.
 * @bodyParam answer.en string required English answer. Example: Tap Add Property from the home screen and follow the steps.
 * @bodyParam answer.ar string required Arabic answer. Example: اضغط على زر إضافة عقار جديد واتبع الخطوات.
 * @bodyParam icon string optional Icon identifier. Example: home_plus
 * @bodyParam sort_order integer optional Display order (ascending). Example: 1
 * @bodyParam is_active boolean optional Whether the FAQ is active. Example: true
 */
class FaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'question' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'array']),
            'question.en' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:500']),
            'question.ar' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:500']),
            'answer' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'array']),
            'answer.en' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:5000']),
            'answer.ar' => array_filter([$isUpdate ? 'sometimes' : null, 'required', 'string', 'max:5000']),
            'icon' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'question' => __('Question'),
            'question.en' => __('English Question'),
            'question.ar' => __('Arabic Question'),
            'answer' => __('Answer'),
            'answer.en' => __('English Answer'),
            'answer.ar' => __('Arabic Answer'),
            'icon' => __('Icon'),
            'sort_order' => __('Sort Order'),
            'is_active' => __('Is Active'),
        ];
    }
}
