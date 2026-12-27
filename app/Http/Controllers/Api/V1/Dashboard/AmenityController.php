<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Dashboard\AmenityRequest;
use App\Http\Resources\Api\V1\Dashboard\AmenityResource;
use App\Models\Amenity;
use App\Repositories\Contracts\AmenityContract;
use Illuminate\Http\JsonResponse;

class AmenityController extends BaseApiController
{
    public function __construct(AmenityContract $repository)
    {
        parent::__construct($repository, AmenityResource::class, 'amenities');
    }

    /**
     * List Active Amenities.
     *
     * Return all active amenities without pagination.
     */
    public function active(): JsonResponse
    {
        $amenities = $this->repository->search(
            filters: ['is_active' => true],
            page: false,
            limit: 0,
            orderBy: 'id',
            orderDir: 'asc'
        );

        return $this->respondWithSuccess(__('Active amenities'), [
            'amenities' => AmenityResource::collection($amenities),
        ]);
    }

    /**
     * Create Amenity.
     *
     * Add a new property amenity with Arabic and English names.
     */
    public function store(AmenityRequest $request): JsonResponse
    {
        $amenity = $this->repository->create($request->validated());

        return $this->respondWithSuccess(__('Amenity added successfully'), [
            'amenity' => AmenityResource::make($amenity->refresh()),
        ]);
    }

    /**
     * Show Amenity Details.
     *
     * Return details for a single amenity including translations.
     */
    public function show(Amenity $amenity): JsonResponse
    {
        return $this->respondWithSuccess(__('Amenity details'), [
            'amenity' => AmenityResource::make($amenity),
        ]);
    }

    /**
     * Update Amenity.
     *
     * Update an existing amenity's Arabic/English name, icon, or active status.
     */
    public function update(AmenityRequest $request, Amenity $amenity): JsonResponse
    {
        $amenity = $this->repository->update($amenity, $request->validated());

        return $this->respondWithSuccess(__('Amenity updated successfully'), [
            'amenity' => AmenityResource::make($amenity),
        ]);
    }

    /**
     * Delete Amenity.
     *
     * Remove an amenity from the system.
     */
    public function destroy(Amenity $amenity): JsonResponse
    {
        $deleted = $this->repository->remove($amenity);

        if (! $deleted) {
            return $this->errorWrongArgs(trans('messages.responses.can_not_delete'));
        }

        return $this->respondWithSuccess(trans('messages.responses.deleted'));
    }

    /**
     * Toggle Amenity Active Status.
     *
     * Enable or disable an amenity's active status.
     */
    public function toggleActive(Amenity $amenity): JsonResponse
    {
        $amenity = $this->repository->toggleActive($amenity);

        return $this->respondWithSuccess(__('Amenity status updated successfully'), [
            'amenity' => AmenityResource::make($amenity),
        ]);
    }
}
