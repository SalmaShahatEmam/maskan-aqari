<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Client\CompoundResource;
use App\Http\Resources\Api\V1\Dashboard\CityResource;
use App\Http\Resources\Api\V1\Dashboard\LocationResource;
use App\Models\City;
use App\Models\Compound;
use App\Models\Location;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    use ApiResponseTrait;

    /**
     * List Active Cities.
     *
     * Return active cities with localized `name` based on `Accept-Language` (`ar` | `en`).
     * Supports optional `?name=` search.
     *
     * @unauthenticated
     */
    public function cities(Request $request): JsonResponse
    {
        $cities = City::query()
            ->where('is_active', true)
            ->when($request->filled('name'), fn ($q) => $q->ofName((string) $request->input('name')))
            ->orderBy('id')
            ->get();

        return $this->respondWithSuccess(__('Cities list'), [
            'cities' => CityResource::collection($cities),
        ]);
    }

    /**
     * List Active Locations (Districts / Areas).
     *
     * Return active locations with `city_id` and localized `name` based on `Accept-Language` (`ar` | `en`).
     * Supports optional `?city_id=` and `?name=` query filters.
     *
     * @unauthenticated
     */
    public function locations(Request $request): JsonResponse
    {
        $locations = Location::query()
            ->where('is_active', true)
            ->when($request->filled('city_id'), fn ($q) => $q->ofCity_id($request->input('city_id')))
            ->when($request->filled('name'), fn ($q) => $q->ofName((string) $request->input('name')))
            ->orderBy('id')
            ->get();

        return $this->respondWithSuccess(__('Locations list'), [
            'locations' => LocationResource::collection($locations),
        ]);
    }

    /**
     * List Active Compounds.
     *
     * Return active compounds with `city_id`, `location_id`, and localized `name` based on `Accept-Language` (`ar` | `en`).
     * Supports optional `?city_id=`, `?location_id=`, and `?name=` query filters.
     *
     * @unauthenticated
     */
    public function compounds(Request $request): JsonResponse
    {
        $compounds = Compound::query()
            ->where('is_active', true)
            ->when($request->filled('city_id'), fn ($q) => $q->ofCity_id($request->input('city_id')))
            ->when($request->filled('location_id'), fn ($q) => $q->ofLocation_id($request->input('location_id')))
            ->when($request->filled('name'), fn ($q) => $q->ofName((string) $request->input('name')))
            ->orderBy('id')
            ->get();

        return $this->respondWithSuccess(__('Compounds list'), [
            'compounds' => CompoundResource::collection($compounds),
        ]);
    }
}
