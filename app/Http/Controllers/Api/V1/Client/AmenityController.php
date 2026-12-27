<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Dashboard\AmenityResource;
use App\Repositories\Contracts\AmenityContract;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AmenityController extends Controller
{
    use ApiResponseTrait;

    public function __construct(protected AmenityContract $repository)
    {
    }

    /**
     * List Active Amenities.
     *
     * Return active property amenities (localized by Accept-Language) for selecting amenity IDs when creating or updating a property.
     *
     * @unauthenticated
     */
    public function index(Request $request): JsonResponse
    {
        $filters = array_filter([
            'name' => $request->input('name'),
            'is_active' => true,
        ], fn ($value) => $value !== null && $value !== '');

        $amenities = $this->repository->search(
            filters: $filters,
            page: false,
            limit: 0,
            orderBy: 'id',
            orderDir: 'asc'
        );

        return $this->respondWithSuccess(__('Amenities list'), [
            'amenities' => AmenityResource::collection($amenities),
        ]);
    }
}
