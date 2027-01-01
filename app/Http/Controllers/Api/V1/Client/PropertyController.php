<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Client\PropertyRequest;
use App\Http\Requests\Api\V1\Client\UpdatePropertyAvailabilityRequest;
use App\Http\Resources\Api\V1\Client\BrokerResource;
use App\Http\Resources\Api\V1\Client\CompanyResource;
use App\Http\Resources\Api\V1\Client\PropertyResource;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Property;
use App\Repositories\Contracts\PropertyContract;
use App\Services\Client\PropertyService;
use Illuminate\Http\JsonResponse;

class PropertyController extends BaseApiController
{
    public function __construct(
        PropertyContract $repository,
        private readonly PropertyService $propertyService
    ) {
        parent::__construct($repository, PropertyResource::class, 'properties');
        $this->relations = ['governorate', 'city.governorate', 'location', 'compound', 'amenities', 'publisher', 'employee', 'createdBy'];
    }

    /**
     * Company Home.
     *
     * Return company details, property statistics, and all company properties ordered from newest to oldest.
     * Accessible by company owner and company employees.
     */
    public function companyHome(): JsonResponse
    {
        $result = $this->propertyService->companyHome(
            user: request()->user(),
            relations: $this->relations,
            limit: (int) request('limit', 10),
            onlyMine: filter_var(request('mine', false), FILTER_VALIDATE_BOOLEAN)
        );

        return $this->respondWithArray([
            'status' => 200,
            'message' => __('Success'),
            'data' => [
                'company' => new CompanyResource($result['company']),
                'stats' => $result['stats'],
                'properties' => PropertyResource::collection($result['properties'])->response()->getData(true),
            ],
        ]);
    }

    public function companyIndex(): JsonResponse
    {
        $company = $this->propertyService->resolveCompany(request()->user());

        $this->conditions = [
            'where' => [
                'publisher_type' => Company::class,
                'publisher_id' => $company->id,
            ],
        ];

        $models = $this->repository->freshQuery()->search(
            filters: request()->all(),
            relations: $this->relations,
            applyOrder: (bool) request('order', $this->order),
            page: (bool) request('page', $this->page),
            limit: (int) request('limit', 10),
            orderBy: (string) request('orderBy', $this->orderBy),
            conditions: $this->conditions
        );

        $paginated = PropertyResource::collection($models)
            ->additional(['status' => 200])
            ->response()
            ->getData(true);

        $paginated['counts'] = $this->repository->getCompanyFilterCounts($company->id);

        return $this->respondWithArray([
            'status' => 200,
            'message' => __('Success'),
            'data' => $paginated,
        ]);
    }

    /**
     * Broker Home.
     *
     * Return broker profile details, unread notifications count, property statistics (mine + marketplace),
     * and paginated properties including the broker's own properties and all published properties from companies,
     * other brokers, and owners.
     *
     * Supports query filters: `scope` (`all` | `mine` | `others`), `mine` (`true`/`false`),
     * `source` (`company` | `broker` | `owner`), `search`/`keyword`/`title`, `property_type`,
     * `city_id`, `location_id`, `compound_id`, `availability_type`, `is_featured`, `limit`, `page`.
     */
    public function brokerHome(): JsonResponse
    {
        $scope = (string) request('scope', 'all');
        if (filter_var(request('mine', false), FILTER_VALIDATE_BOOLEAN)) {
            $scope = 'mine';
        }

        $result = $this->propertyService->brokerHome(
            user: request()->user(),
            filters: request()->all(),
            relations: $this->relations,
            limit: (int) request('limit', 10),
            scope: $scope
        );

        return $this->respondWithArray([
            'status' => 200,
            'message' => __('Success'),
            'data' => [
                'broker' => new BrokerResource($result['broker']),
                'unread_notifications_count' => $result['unread_notifications_count'],
                'saved_properties_count' => $result['saved_properties_count'],
                'stats' => $result['stats'],
                'properties' => PropertyResource::collection($result['properties'])->response()->getData(true),
            ],
        ]);
    }

    /**
     * List Broker Properties.
     *
     * Return paginated properties belonging to the authenticated broker with filter support and filter counts.
     */
    public function brokerIndex(): JsonResponse
    {
        $broker = $this->propertyService->resolveBroker(request()->user());

        $this->conditions = [
            'where' => [
                'publisher_type' => Broker::class,
                'publisher_id' => $broker->id,
            ],
        ];

        $models = $this->repository->freshQuery()->search(
            filters: request()->all(),
            relations: $this->relations,
            applyOrder: (bool) request('order', $this->order),
            page: (bool) request('page', $this->page),
            limit: (int) request('limit', 10),
            orderBy: (string) request('orderBy', $this->orderBy),
            conditions: $this->conditions
        );

        $paginated = PropertyResource::collection($models)
            ->additional(['status' => 200])
            ->response()
            ->getData(true);

        $paginated['counts'] = $this->repository->getPublisherFilterCounts(Broker::class, $broker->id);

        return $this->respondWithArray([
            'status' => 200,
            'message' => __('Success'),
            'data' => $paginated,
        ]);
    }

    public function show(Property $property): JsonResponse
    {
        return $this->respondWithModel($property);
    }

    public function store(PropertyRequest $request): JsonResponse
    {
        $property = $this->propertyService->create($request->user(), $request);

        return $this->respondWithModel($property, 201);
    }

    public function update(PropertyRequest $request, Property $property): JsonResponse
    {
        $property = $this->propertyService->update($request->user(), $property, $request);

        return $this->respondWithModel($property);
    }

    /**
     * Update Property Availability.
     *
     * Change a property's availability state: `available_now`, `available_later` (from/to dates), or `unavailable`.
     */
    public function updateAvailability(UpdatePropertyAvailabilityRequest $request, Property $property): JsonResponse
    {
        $property = $this->propertyService->updateAvailability(
            $request->user(),
            $property,
            $request->validated()
        );

        return $this->respondWithModel($property);
    }

    /**
     * Delete Single Gallery Image.
     *
     * Remove a single image from a property's gallery by its media ID.
     */
    public function deleteGalleryImage(Property $property, int $mediaId): JsonResponse
    {
        $property = $this->propertyService->deleteGalleryImage(
            request()->user(),
            $property,
            $mediaId
        );

        return $this->respondWithModel($property);
    }

    public function destroy(Property $property): JsonResponse
    {
        $this->propertyService->delete(request()->user(), $property);

        return $this->respondWithSuccess(__('Deleted Successfully'));
    }
}
