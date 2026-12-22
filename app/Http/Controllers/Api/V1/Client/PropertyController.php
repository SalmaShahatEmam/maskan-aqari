<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Enum\PropertyStatusEnum;
use App\Enum\UserTypeEnum;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Client\PropertyRequest;
use App\Http\Resources\Api\V1\Client\PropertyResource;
use App\Models\Company;
use App\Models\Property;
use App\Repositories\Contracts\PropertyContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PropertyController extends BaseApiController
{
    public function __construct(PropertyContract $repository)
    {
        parent::__construct($repository, PropertyResource::class, 'properties');
        $this->relations = ['city', 'location', 'amenities', 'publisher'];
    }

    public function show(Property $property): JsonResponse
    {
        return $this->respondWithModel($property);
    }

    public function store(PropertyRequest $request): JsonResponse
    {
        $user = $request->user();
        $publisher = $this->resolvePublisher($user);

        if (!$publisher) {
            return $this->errorForbidden(__('You must complete a company, broker, or owner profile before adding a property.'));
        }

        $validated = $request->validated();
        $amenities = $validated['amenities'] ?? [];
        $data = Arr::except($validated, ['amenities', 'cover', 'gallery']);

        $data['publisher_id'] = $publisher->id;
        $data['publisher_type'] = $publisher::class;
        $data['created_by'] = $user->id;
        $data['status'] = $data['status'] ?? PropertyStatusEnum::PUBLISHED->value;
        $data['is_active'] = true;

        $property = DB::transaction(function () use ($request, $data, $amenities) {
            $property = $this->repository->create($data);

            if (!empty($amenities)) {
                $property->amenities()->sync($amenities);
            }

            if ($request->hasFile('cover')) {
                $property->addMediaFromRequest('cover')->toMediaCollection('cover');
            }

            if ($request->hasFile('gallery')) {
                foreach ($request->file('gallery') as $image) {
                    $property->addMedia($image)->toMediaCollection('gallery');
                }
            }

            return $property;
        });

        return $this->respondWithModel($property, 201);
    }

    public function update(PropertyRequest $request, Property $property): JsonResponse
    {
        $publisher = $this->resolvePublisher($request->user());

        if (!$this->ownsProperty($publisher, $property)) {
            return $this->errorForbidden(__('Forbidden'));
        }

        $validated = $request->validated();
        $hasAmenities = array_key_exists('amenities', $validated);
        $amenities = $validated['amenities'] ?? [];
        $data = Arr::except($validated, ['amenities', 'cover', 'gallery']);

        $property = DB::transaction(function () use ($request, $property, $data, $hasAmenities, $amenities) {
            if (!empty($data)) {
                $property->update($data);
            }

            if ($hasAmenities) {
                $property->amenities()->sync($amenities);
            }

            if ($request->hasFile('cover')) {
                $property->addMediaFromRequest('cover')->toMediaCollection('cover');
            }

            if ($request->hasFile('gallery')) {
                foreach ($request->file('gallery') as $image) {
                    $property->addMedia($image)->toMediaCollection('gallery');
                }
            }

            return $property;
        });

        return $this->respondWithModel($property);
    }

    public function destroy(Property $property): JsonResponse
    {
        $publisher = $this->resolvePublisher(request()->user());

        if (!$this->ownsProperty($publisher, $property)) {
            return $this->errorForbidden(__('Forbidden'));
        }

        $property->delete();

        return $this->respondWithSuccess(__('Deleted Successfully'));
    }

    private function resolvePublisher($user): ?Model
    {
        if (!$user) {
            return null;
        }

        if (in_array($user->type, UserTypeEnum::companyTypes(), true)) {
            return $user->company_id ? Company::find($user->company_id) : $user->ownedCompany()->first();
        }

        if ($user->type === UserTypeEnum::BROKER) {
            return $user->broker()->first();
        }

        if ($user->type === UserTypeEnum::OWNER) {
            return $user->owner()->first();
        }

        return null;
    }

    private function ownsProperty(?Model $publisher, Property $property): bool
    {
        return $publisher !== null
            && $property->publisher_type === $publisher::class
            && (int) $property->publisher_id === (int) $publisher->id;
    }
}
