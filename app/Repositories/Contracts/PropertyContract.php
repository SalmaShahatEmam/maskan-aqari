<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PropertyContract extends BaseContract
{
    /**
     * @return array{total_properties: int, available_properties: int, unavailable_properties: int, scheduled_properties: int, featured_properties: int, employees_count: int}
     */
    public function getCompanyStats(int $companyId): array;

    /**
     * @return array{all: int, available_now: int, available_later: int, unavailable: int, featured: int}
     */
    public function getCompanyFilterCounts(int $companyId): array;

    /**
     * @return array{total_properties: int, available_properties: int, unavailable_properties: int, scheduled_properties: int, featured_properties: int}
     */
    public function getPublisherStats(string $publisherType, int $publisherId): array;

    /**
     * @return array{all: int, available_now: int, available_later: int, unavailable: int, featured: int}
     */
    public function getPublisherFilterCounts(string $publisherType, int $publisherId): array;

    /**
     * @param  array<int, string>  $relations
     */
    public function getCompanyProperties(
        int $companyId,
        array $relations = [],
        int $limit = 10,
        ?int $createdBy = null
    ): LengthAwarePaginator;

    /**
     * @param  array<int, string>  $relations
     */
    public function getPublisherProperties(
        string $publisherType,
        int $publisherId,
        array $relations = [],
        int $limit = 10,
        ?int $createdBy = null
    ): LengthAwarePaginator;
}
