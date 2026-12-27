<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Dashboard\PrivacyPolicySectionResource;
use App\Repositories\Contracts\PrivacyPolicySectionContract;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

class PrivacyPolicyController extends Controller
{
    use ApiResponseTrait;

    public function __construct(protected PrivacyPolicySectionContract $repository)
    {
    }

    /**
     * Get Privacy Policy.
     *
     * Return active privacy policy sections localized by Accept-Language, ordered by sort_order, with the latest update timestamp.
     *
     * @unauthenticated
     */
    public function index(): JsonResponse
    {
        $sections = $this->repository->search(
            filters: ['is_active' => true],
            page: false,
            limit: 0,
            orderBy: 'sort_order',
            orderDir: 'asc'
        );

        $lastUpdated = $sections->max('updated_at');

        return $this->respondWithSuccess(__('Privacy policy'), [
            'last_updated' => $lastUpdated?->toISOString(),
            'sections' => PrivacyPolicySectionResource::collection($sections),
        ]);
    }
}
