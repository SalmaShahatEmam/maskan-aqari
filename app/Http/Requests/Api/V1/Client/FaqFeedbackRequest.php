<?php

namespace App\Http\Requests\Api\V1\Client;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @bodyParam is_helpful boolean required Whether the FAQ answer was helpful. Example: true
 * @bodyParam comment string optional Optional feedback note. Example: Very clear answer.
 */
class FaqFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_helpful' => ['required', 'boolean'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'is_helpful' => __('Helpful'),
            'comment' => __('Comment'),
        ];
    }
}
