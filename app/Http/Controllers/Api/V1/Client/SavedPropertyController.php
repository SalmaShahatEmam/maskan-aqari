<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Client\PropertyResource;
use App\Models\Property;
use App\Services\Client\SavedPropertyService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedPropertyController extends Controller
{
    use ApiResponseTrait;

    /**
     * @var array<int, string>
     */
    private array $relations = ['governorate', 'city.governorate', 'location', 'compound', 'amenities', 'publisher', 'employee', 'createdBy'];

    public function __construct(
        private readonly SavedPropertyService $savedPropertyService
    ) {
    }

    /**
     * List Saved Properties (المحفوظات).
     *
     * Return paginated properties saved/bookmarked by the authenticated user (most recently saved first).
     * Supports optional search and filters (`search`/`keyword`/`title`, `property_type`, `availability_type`, `city_id`, `location_id`, `compound_id`, `limit`, `page`).
     */
    public function index(Request $request): JsonResponse
    {
        $properties = $this->savedPropertyService->list(
            user: $request->user(),
            filters: $request->all(),
            relations: $this->relations,
            limit: (int) $request->input('limit', 10)
        );

        $paginated = PropertyResource::collection($properties)
            ->additional(['status' => 200])
            ->response()
            ->getData(true);

        $paginated['saved_count'] = $request->user()->savedProperties()->count();

        return $this->respondWithArray([
            'status' => 200,
            'message' => __('Success'),
            'data' => $paginated,
        ]);
    }

    /**
     * Save Property to Bookmarks.
     *
     * Add a property to the authenticated user's saved list (idempotent).
     */
    public function store(Request $request, Property $property): JsonResponse
    {
        $result = $this->savedPropertyService->save($request->user(), $property);

        return $this->respondWithSuccess(__('Property saved successfully'), [
            'property_id' => $property->id,
            'is_saved' => $result['is_saved'],
            'saved_count' => $result['saved_count'],
        ]);
    }

    /**
     * Toggle Saved Property.
     *
     * Save the property if not saved yet, or remove it from the saved list if already saved.
     */
    public function toggle(Request $request, Property $property): JsonResponse
    {
        $result = $this->savedPropertyService->toggle($request->user(), $property);

        return $this->respondWithSuccess(
            $result['is_saved'] ? __('Property saved successfully') : __('Property removed from saved list'),
            [
                'property_id' => $property->id,
                'is_saved' => $result['is_saved'],
                'saved_count' => $result['saved_count'],
            ]
        );
    }

    /**
     * Remove Property from Saved List.
     *
     * Unsave a property from the authenticated user's saved list.
     */
    public function destroy(Request $request, Property $property): JsonResponse
    {
        $result = $this->savedPropertyService->unsave($request->user(), $property);

        return $this->respondWithSuccess(__('Property removed from saved list'), [
            'property_id' => $property->id,
            'is_saved' => $result['is_saved'],
            'saved_count' => $result['saved_count'],
        ]);
    }
}
