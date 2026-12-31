<?php

namespace App\Services\Client;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\UserTypeEnum;
use App\Http\Requests\Api\V1\Client\PropertyRequest;
use App\Models\Broker;
use App\Models\City;
use App\Models\Company;
use App\Models\Compound;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\PropertyContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PropertyService
{
    public function __construct(
        private readonly PropertyContract $repository
    ) {
    }

    public function resolveCompany(User $user): Company
    {
        if (!in_array($user->type, UserTypeEnum::companyTypes(), true)) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        $company = $this->resolvePublisher($user);

        if (!$company instanceof Company) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        return $company;
    }

    public function resolveBroker(User $user): Broker
    {
        if ($user->type !== UserTypeEnum::BROKER) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        $broker = $user->broker()->first();

        if (! $broker instanceof Broker) {
            throw new AccessDeniedHttpException(__('You must complete a broker profile first.'));
        }

        return $broker;
    }

    public function create(User $user, PropertyRequest $request): Property
    {
        $publisher = $this->resolvePublisher($user);

        if (!$publisher) {
            throw new AccessDeniedHttpException(
                __('You must complete a company, broker, or owner profile before adding a property.')
            );
        }

        $validated = $request->validated();
        $amenities = $validated['amenities'] ?? [];
        $data = Arr::except($validated, ['amenities', 'cover', 'gallery', 'remove_gallery_ids']);

        if (! empty($data['city_id']) && empty($data['governorate_id'])) {
            $data['governorate_id'] = City::find($data['city_id'])?->governorate_id;
        }

        if (! empty($data['compound_id']) && blank($data['compound_name'] ?? null)) {
            $data['compound_name'] = Compound::find($data['compound_id'])?->name;
        }

        foreach (['is_featured', 'currency', 'availability_type', 'status'] as $nonNullableField) {
            if (array_key_exists($nonNullableField, $data) && $data[$nonNullableField] === null) {
                unset($data[$nonNullableField]);
            }
        }

        $data['publisher_id'] = $publisher->id;
        $data['publisher_type'] = $publisher::class;
        $data['created_by'] = $user->id;
        $data['employee_id'] = $user->type === UserTypeEnum::COMPANY_EMPLOYEE
            ? $user->employee?->id
            : null;
        $data['status'] = $data['status'] ?? PropertyStatusEnum::PUBLISHED->value;
        $data['availability_type'] = $data['availability_type'] ?? AvailabilityTypeEnum::AVAILABLE_NOW->value;
        $data['currency'] = $data['currency'] ?? 'EGP';
        $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
        $data['is_active'] = true;

        return DB::transaction(function () use ($request, $data, $amenities) {
            $property = $this->repository->create($data);

            if (!empty($amenities)) {
                $property->amenities()->sync($amenities);
            }

            $this->syncMedia($property, $request);

            return $property;
        });
    }

    public function update(User $user, Property $property, PropertyRequest $request): Property
    {
        $publisher = $this->resolvePublisher($user);

        if (!$this->ownsProperty($publisher, $property)) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        $validated = $request->validated();
        $hasAmenities = array_key_exists('amenities', $validated);
        $amenities = $validated['amenities'] ?? [];
        $removeGalleryIds = array_values(array_filter(array_map('intval', $validated['remove_gallery_ids'] ?? [])));
        $data = Arr::except($validated, ['amenities', 'cover', 'gallery', 'remove_gallery_ids']);

        if (! empty($data['city_id']) && empty($data['governorate_id'])) {
            $data['governorate_id'] = City::find($data['city_id'])?->governorate_id;
        }

        if (! empty($data['compound_id']) && blank($data['compound_name'] ?? null)) {
            $data['compound_name'] = Compound::find($data['compound_id'])?->name;
        }

        foreach (['is_featured', 'currency', 'availability_type', 'status'] as $nonNullableField) {
            if (array_key_exists($nonNullableField, $data) && $data[$nonNullableField] === null) {
                unset($data[$nonNullableField]);
            }
        }

        return DB::transaction(function () use ($request, $property, $data, $hasAmenities, $amenities, $removeGalleryIds) {
            if (!empty($data)) {
                $property->update($data);
            }

            if ($hasAmenities) {
                $property->amenities()->sync($amenities);
            }

            if (! empty($removeGalleryIds)) {
                $property->media()
                    ->where('collection_name', 'gallery')
                    ->whereIn('id', $removeGalleryIds)
                    ->get()
                    ->each
                    ->delete();
            }

            $this->syncMedia($property, $request);

            return $property->fresh();
        });
    }

    public function deleteGalleryImage(User $user, Property $property, int $mediaId): Property
    {
        $publisher = $this->resolvePublisher($user);

        if (! $this->ownsProperty($publisher, $property)) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        $media = $property->media()
            ->where('collection_name', 'gallery')
            ->where('id', $mediaId)
            ->first();

        if (! $media) {
            throw new NotFoundHttpException(__('Not Found'));
        }

        $media->delete();

        return $property->fresh();
    }

    public function delete(User $user, Property $property): void
    {
        $publisher = $this->resolvePublisher($user);

        if (!$this->ownsProperty($publisher, $property)) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        if (
            $user->type === UserTypeEnum::COMPANY_EMPLOYEE
            && !$user->roles()->where('slug', Role::ROLE_COMPANY_MANAGER)->exists()
        ) {
            throw new AccessDeniedHttpException(__('You do not have permission to delete properties.'));
        }

        $property->delete();
    }

    /**
     * @param  array<int, string>  $relations
     * @return array{company: Company, stats: array{total_properties: int, available_properties: int, unavailable_properties: int, scheduled_properties: int, featured_properties: int, employees_count: int}, properties: LengthAwarePaginator}
     */
    public function companyHome(User $user, array $relations = [], int $limit = 10, bool $onlyMine = false): array
    {
        $company = $this->resolveCompany($user)->loadMissing(['city', 'location']);

        return [
            'company' => $company,
            'stats' => $this->repository->getCompanyStats($company->id),
            'properties' => $this->repository->getCompanyProperties(
                companyId: $company->id,
                relations: $relations,
                limit: $limit,
                createdBy: $onlyMine ? $user->id : null
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $relations
     * @return array{
     *     broker: Broker,
     *     unread_notifications_count: int,
     *     stats: array{
     *         total_properties: int,
     *         my_properties_count: int,
     *         other_properties_count: int,
     *         available_properties: int,
     *         unavailable_properties: int,
     *         scheduled_properties: int,
     *         featured_properties: int,
     *         by_source: array{company: int, broker: int, owner: int}
     *     },
     *     properties: LengthAwarePaginator
     * }
     */
    public function brokerHome(
        User $user,
        array $filters = [],
        array $relations = [],
        int $limit = 10,
        string $scope = 'all'
    ): array {
        $broker = $this->resolveBroker($user)->loadMissing(['user']);
        $normalizedScope = in_array($scope, ['all', 'mine', 'others'], true) ? $scope : 'all';

        return [
            'broker' => $broker,
            'unread_notifications_count' => $user->unreadNotifications()->count(),
            'saved_properties_count' => $user->savedProperties()->count(),
            'stats' => $this->repository->getBrokerHomeStats($broker->id),
            'properties' => $this->repository->getBrokerHomeProperties(
                brokerId: $broker->id,
                filters: $filters,
                relations: $relations,
                limit: $limit,
                scope: $normalizedScope
            ),
        ];
    }

    public function updateAvailability(User $user, Property $property, array $validated): Property
    {
        $publisher = $this->resolvePublisher($user);

        if (!$this->ownsProperty($publisher, $property)) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        $availabilityType = $validated['availability_type'];
        $isScheduled = $availabilityType === AvailabilityTypeEnum::AVAILABLE_LATER->value;

        $property->update([
            'availability_type' => $availabilityType,
            'available_from' => $isScheduled ? ($validated['available_from'] ?? null) : null,
            'available_to' => $isScheduled ? ($validated['available_to'] ?? null) : null,
        ]);

        return $property->fresh();
    }

    public function resolvePublisher(?User $user): ?Model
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

    public function ownsProperty(?Model $publisher, Property $property): bool
    {
        return $publisher !== null
            && $property->publisher_type === $publisher::class
            && (int) $property->publisher_id === (int) $publisher->id;
    }

    private function syncMedia(Property $property, PropertyRequest $request): void
    {
        if ($request->hasFile('cover')) {
            $property->addMediaFromRequest('cover')->toMediaCollection('cover');
        }

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $image) {
                $property->addMedia($image)->toMediaCollection('gallery');
            }
        }
    }
}
