<?php

namespace App\Http\Requests\Api\V1\Client;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @bodyParam properties array required List of properties to include in the PDF brochure (1 to 20 items).
 * @bodyParam properties[].property_id integer required Property ID. Example: 12
 * @bodyParam properties[].daily_price number optional Custom daily offer price for the PDF only (does not modify DB). Example: 2500
 * @bodyParam properties[].weekly_price number optional Custom weekly offer price for the PDF only. Example: 15000
 * @bodyParam properties[].monthly_price number optional Custom monthly offer price for the PDF only. Example: 26000
 * @bodyParam properties[].yearly_price number optional Custom yearly offer price for the PDF only. Example: 280000
 * @bodyParam show_phone boolean optional Show broker phone number for direct contact. Defaults to true. Example: true
 * @bodyParam show_whatsapp boolean optional Show broker WhatsApp number with direct chat link. Defaults to true. Example: true
 * @bodyParam show_brand boolean optional Show broker public logo and public brand name. Defaults to true. Example: true
 * @bodyParam include_map boolean optional Include property general location and Google Maps link. Defaults to true. Example: true
 * @bodyParam download boolean optional If true, streams the PDF binary directly; if false (default), returns JSON with pdf_url. Example: false
 * @bodyParam locale string optional Brochure language: ar or en (defaults to Accept-Language header). Example: ar
 */
class GenerateBrokerPropertiesPdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'properties' => ['required', 'array', 'min:1', 'max:20'],
            'properties.*.property_id' => ['required', 'integer', 'distinct', 'exists:properties,id'],
            'properties.*.daily_price' => ['nullable', 'numeric', 'min:0'],
            'properties.*.weekly_price' => ['nullable', 'numeric', 'min:0'],
            'properties.*.monthly_price' => ['nullable', 'numeric', 'min:0'],
            'properties.*.yearly_price' => ['nullable', 'numeric', 'min:0'],
            'show_phone' => ['sometimes', 'boolean'],
            'show_whatsapp' => ['sometimes', 'boolean'],
            'show_brand' => ['sometimes', 'boolean'],
            'include_map' => ['sometimes', 'boolean'],
            'download' => ['sometimes', 'boolean'],
            'locale' => ['sometimes', 'string', 'in:ar,en'],
        ];
    }

    public function attributes(): array
    {
        return [
            'properties' => __('Properties'),
            'properties.*.property_id' => __('Property'),
            'properties.*.daily_price' => __('Daily Price'),
            'properties.*.weekly_price' => __('Weekly Price'),
            'properties.*.monthly_price' => __('Monthly Price'),
            'properties.*.yearly_price' => __('Yearly Price'),
        ];
    }
}
