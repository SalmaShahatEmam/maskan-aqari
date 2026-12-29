<?php

namespace App\Repositories\Concretes;

use App\Enum\AvailabilityTypeEnum;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Property;
use App\Repositories\Contracts\PropertyContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PropertyConcrete extends BaseConcrete implements PropertyContract
{
    public function __construct(Property $model)
    {
        parent::__construct($model);
    }

    public function getCompanyStats(int $companyId): array
    {
        $row = $this->model->newQuery()
            ->where('publisher_type', Company::class)
            ->where('publisher_id', $companyId)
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
        $employeesCount = Employee::query()
            ->where('company_id', $companyId)
            ->count();

        return [
            'total_properties' => $total,
            'available_properties' => $available,
            'unavailable_properties' => max($total - $available, 0),
            'scheduled_properties' => $scheduled,
            'featured_properties' => $featured,
            'employees_count' => $employeesCount,
        ];
    }

    public function getCompanyFilterCounts(int $companyId): array
    {
        $row = $this->model->newQuery()
            ->where('publisher_type', Company::class)
            ->where('publisher_id', $companyId)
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
        $perPage = max(1, min($limit, 100));

        return $this->model->newQuery()
            ->with($relations)
            ->where('publisher_type', Company::class)
            ->where('publisher_id', $companyId)
            ->when($createdBy !== null, fn ($query) => $query->where('created_by', $createdBy))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
