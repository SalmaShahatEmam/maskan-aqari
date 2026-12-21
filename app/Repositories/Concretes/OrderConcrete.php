<?php

namespace App\Repositories\Concretes;

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use App\Models\Order;
use App\Repositories\Contracts\OrderContract;

class OrderConcrete extends BaseConcrete implements OrderContract
{
    private const ALLOWED_ORDER_BY = ['id', 'total_price', 'final_amount', 'status', 'payment_status', 'created_at', 'updated_at'];

    /**
     * OrderConcrete constructor.
     */
    public function __construct(Order $model)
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

    public function updateStatus(Order $order, OrderStatusEnum $status): Order
    {
        return $this->update($order, ['status' => $status->value]);
    }

    public function updatePaymentStatus(Order $order, PaymentStatusEnum $paymentStatus): Order
    {
        return $this->update($order, ['payment_status' => $paymentStatus->value]);
    }
}
