<?php

namespace App\Repositories\Concretes;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Owner;
use App\Models\Property;
use App\Repositories\Contracts\PropertyContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PropertyConcrete extends BaseConcrete implements PropertyContract
{
    public function __construct(Property $model)
    {
        parent::__construct($model);
    }

    public function getCompanyStats(int $companyId): array
    {
        $stats = $this->getPublisherStats(Company::class, $companyId);
        $stats['employees_count'] = Employee::query()
            ->where('company_id', $companyId)
            ->count();

        return $stats;
    }

    public function getCompanyFilterCounts(int $companyId): array
    {
        return $this->getPublisherFilterCounts(Company::class, $companyId);
    }

    public function getPublisherStats(string $publisherType, int $publisherId): array
    {
        $row = $this->model->newQuery()
            ->whereIn('publisher_type', [$publisherType, class_basename($publisherType)])
            ->where('publisher_id', $publisherId)
            ->selectRaw('COUNT(*) as total_properties')
            ->selectRaw(
                'SUM(CASE WHEN is_active = 1 AND availability_type = ? THEN 1 ELSE 0 END) as available_properties',
                [AvailabilityTypeEnum::AVAILABLE_NOW->value]
            )
            ->selectRaw(
                'SUM(CASE WHEN is_active = 1 AND availability_type = ? THEN 1 ELSE 0 END) as scheduled_properties',
                [AvailabilityTypeEnum::AVAILABLE_LATER->value]
            )
            ->selectRaw('SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) as featured_properties')
            ->first();

        $total = (int) ($row->total_properties ?? 0);
        $available = (int) ($row->available_properties ?? 0);
        $scheduled = (int) ($row->scheduled_properties ?? 0);
        $featured = (int) ($row->featured_properties ?? 0);

        return [
            'total_properties' => $total,
            'available_properties' => $available,
            'unavailable_properties' => max($total - $available, 0),
            'scheduled_properties' => $scheduled,
            'featured_properties' => $featured,
        ];
    }

    public function getPublisherFilterCounts(string $publisherType, int $publisherId): array
    {
        $row = $this->model->newQuery()
            ->whereIn('publisher_type', [$publisherType, class_basename($publisherType)])
            ->where('publisher_id', $publisherId)
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw(
                'SUM(CASE WHEN availability_type = ? THEN 1 ELSE 0 END) as available_now_count',
                [AvailabilityTypeEnum::AVAILABLE_NOW->value]
            )
            ->selectRaw(
                'SUM(CASE WHEN availability_type = ? THEN 1 ELSE 0 END) as available_later_count',
                [AvailabilityTypeEnum::AVAILABLE_LATER->value]
            )
            ->selectRaw(
                'SUM(CASE WHEN availability_type = ? THEN 1 ELSE 0 END) as unavailable_count',
                [AvailabilityTypeEnum::UNAVAILABLE->value]
            )
            ->selectRaw('SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) as featured_count')
            ->first();

        return [
            'all' => (int) ($row->total_count ?? 0),
            'available_now' => (int) ($row->available_now_count ?? 0),
            'available_later' => (int) ($row->available_later_count ?? 0),
            'unavailable' => (int) ($row->unavailable_count ?? 0),
            'featured' => (int) ($row->featured_count ?? 0),
        ];
    }

    public function getCompanyProperties(
        int $companyId,
        array $relations = [],
        int $limit = 10,
        ?int $createdBy = null
    ): LengthAwarePaginator {
        return $this->getPublisherProperties(
            publisherType: Company::class,
            publisherId: $companyId,
            relations: $relations,
            limit: $limit,
            createdBy: $createdBy
        );
    }

    public function getPublisherProperties(
        string $publisherType,
        int $publisherId,
        array $relations = [],
        int $limit = 10,
        ?int $createdBy = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($limit, 100));

        return $this->model->newQuery()
            ->with($relations)
            ->whereIn('publisher_type', [$publisherType, class_basename($publisherType)])
            ->where('publisher_id', $publisherId)
            ->when($createdBy !== null, fn ($query) => $query->where('created_by', $createdBy))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getBrokerHomeStats(int $brokerId): array
    {
        $baseQuery = $this->applyBrokerHomeScope($this->model->newQuery(), $brokerId, 'all');

        $row = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_properties')
            ->selectRaw(
                'SUM(CASE WHEN publisher_type IN (?, ?) AND publisher_id = ? THEN 1 ELSE 0 END) as my_properties_count',
                [Broker::class, 'Broker', $brokerId]
            )
            ->selectRaw(
                'SUM(CASE WHEN is_active = 1 AND availability_type = ? THEN 1 ELSE 0 END) as available_properties',
                [AvailabilityTypeEnum::AVAILABLE_NOW->value]
            )
            ->selectRaw(
                'SUM(CASE WHEN is_active = 1 AND availability_type = ? THEN 1 ELSE 0 END) as scheduled_properties',
                [AvailabilityTypeEnum::AVAILABLE_LATER->value]
            )
            ->selectRaw('SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) as featured_properties')
            ->selectRaw(
                'SUM(CASE WHEN publisher_type IN (?, ?) THEN 1 ELSE 0 END) as company_count',
                [Company::class, 'Company']
            )
            ->selectRaw(
                'SUM(CASE WHEN publisher_type IN (?, ?) AND publisher_id != ? THEN 1 ELSE 0 END) as other_broker_count',
                [Broker::class, 'Broker', $brokerId]
            )
            ->selectRaw(
                'SUM(CASE WHEN publisher_type IN (?, ?) THEN 1 ELSE 0 END) as owner_count',
                [Owner::class, 'Owner']
            )
            ->first();

        $total = (int) ($row->total_properties ?? 0);
        $mine = (int) ($row->my_properties_count ?? 0);
        $available = (int) ($row->available_properties ?? 0);
        $scheduled = (int) ($row->scheduled_properties ?? 0);
        $featured = (int) ($row->featured_properties ?? 0);

        return [
            'total_properties' => $total,
            'my_properties_count' => $mine,
            'other_properties_count' => max($total - $mine, 0),
            'available_properties' => $available,
            'unavailable_properties' => max($total - $available, 0),
            'scheduled_properties' => $scheduled,
            'featured_properties' => $featured,
            'by_source' => [
                'company' => (int) ($row->company_count ?? 0),
                'broker' => (int) ($row->other_broker_count ?? 0),
                'owner' => (int) ($row->owner_count ?? 0),
            ],
        ];
    }

    public function getBrokerHomeProperties(
        int $brokerId,
        array $filters = [],
        array $relations = [],
        int $limit = 10,
        string $scope = 'all'
    ): LengthAwarePaginator {
        $perPage = max(1, min($limit, 100));

        $query = $this->applyBrokerHomeScope($this->model->newQuery(), $brokerId, $scope);

        $source = strtolower(trim((string) ($filters['source'] ?? '')));
        if ($source !== '') {
            $sourceTypes = match ($source) {
                'company' => [Company::class, 'Company'],
                'broker' => [Broker::class, 'Broker'],
                'owner' => [Owner::class, 'Owner'],
                default => null,
            };

            if ($sourceTypes !== null) {
                $query->whereIn('publisher_type', $sourceTypes);
            }
        }

        $safeFilters = array_diff_key($filters, array_flip(['source', 'scope', 'mine', 'publisher_type', 'publisher_id']));

        $query = $this->baseSearch(
            query: $query,
            filters: $safeFilters,
            relations: $relations
        );

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    private function applyBrokerHomeScope(Builder $query, int $brokerId, string $scope): Builder
    {
        $brokerTypes = [Broker::class, 'Broker'];

        if ($scope === 'mine') {
            return $query
                ->whereIn('publisher_type', $brokerTypes)
                ->where('publisher_id', $brokerId);
        }

        if ($scope === 'others') {
            return $query
                ->where('status', PropertyStatusEnum::PUBLISHED->value)
                ->where('is_active', true)
                ->where(function (Builder $q) use ($brokerTypes, $brokerId): void {
                    $q->whereNotIn('publisher_type', $brokerTypes)
                        ->orWhere('publisher_id', '!=', $brokerId);
                });
        }

        return $query->where(function (Builder $q) use ($brokerTypes, $brokerId): void {
            $q->where(function (Builder $mine) use ($brokerTypes, $brokerId): void {
                $mine->whereIn('publisher_type', $brokerTypes)
                    ->where('publisher_id', $brokerId);
            })->orWhere(function (Builder $others): void {
                $others->where('status', PropertyStatusEnum::PUBLISHED->value)
                    ->where('is_active', true);
            });
        });
    }
}
