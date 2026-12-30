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

    /**
     * @return array{
     *     total_properties: int,
     *     my_properties_count: int,
     *     other_properties_count: int,
     *     available_properties: int,
     *     unavailable_properties: int,
     *     scheduled_properties: int,
     *     featured_properties: int,
     *     by_source: array{company: int, broker: int, owner: int}
     * }
     */
    public function getBrokerHomeStats(int $brokerId): array;

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $relations
     */
    public function getBrokerHomeProperties(
        int $brokerId,
        array $filters = [],
        array $relations = [],
        int $limit = 10,
        string $scope = 'all'
    ): LengthAwarePaginator;
}
