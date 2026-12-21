<?php

namespace App\Repositories\Concretes;

use App\Models\Item;
use App\Repositories\Contracts\ItemContract;

class ItemConcrete extends BaseConcrete implements ItemContract
{
    private const ALLOWED_ORDER_BY = ['id', 'price', 'is_active', 'created_at', 'updated_at'];

    /**
     * ItemConcrete constructor.
     */
    public function __construct(Item $model)
    {
        parent::__construct($model);
    }

    public function search(
        array $filters = [],
        array $relations = [],
        bool $applyOrder = true,
        bool $page = true,
        int $limit = self::LIMIT,
        string $orderBy = self::ORDER_BY,
        string $orderDir = self::ORDER_DIR,
        array $conditions = [],
    ): mixed {
        $safeOrderBy = in_array($orderBy, self::ALLOWED_ORDER_BY, true) ? $orderBy : self::ORDER_BY;
        $safeOrderDir = in_array(strtolower($orderDir), ['asc', 'desc'], true) ? strtolower($orderDir) : self::ORDER_DIR;
        $safeLimit = $limit > 0 ? min($limit, 100) : self::LIMIT;

        return parent::search(
            filters: $filters,
            relations: $relations,
            applyOrder: $applyOrder,
            page: $page,
            limit: $safeLimit,
            orderBy: $safeOrderBy,
            orderDir: $safeOrderDir,
            conditions: $conditions,
        );
    }

    public function toggleActive(Item $item): Item
    {
        return $this->update($item, ['is_active' => ! $item->is_active]);
    }
}
