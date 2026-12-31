<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

class TermsAndConditionsController extends Controller
{
    use ApiResponseTrait;

    /**
     * Get Terms and Conditions.
     *
     * Return localized terms and conditions content based on Accept-Language (`ar` | `en`).
     *
     * @unauthenticated
     *
     * @response 200 scenario="Success" {
     *   "status": 200,
     *   "message": "Terms and conditions",
     *   "data": {
     *     "content": "Terms text...",
     *     "locale": "ar",
     *     "last_updated": "2026-12-31T12:00:00.000000Z"
     *   },
     *   "errors": {}
     * }
     */
    public function index(): JsonResponse
    {
        $locale = app()->getLocale();
        $setting = Setting::query()->where('key', 'terms-and-conditions')->first();
        $rawValue = $setting ? collect($setting->value)->toArray() : [];
        $content = (string) ($rawValue[$locale] ?? $rawValue['en'] ?? $rawValue['ar'] ?? '');

        return $this->respondWithSuccess(__('Terms and conditions'), [
            'content' => $content,
            'locale' => $locale,
            'last_updated' => $setting?->updated_at?->toISOString(),
        ]);
    }
}
