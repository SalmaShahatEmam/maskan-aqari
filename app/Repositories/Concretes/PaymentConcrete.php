<?php

namespace App\Repositories\Concretes;

use App\Enum\Order\PaymentStatusEnum;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentContract;

class PaymentConcrete extends BaseConcrete implements PaymentContract
{
    private const ALLOWED_ORDER_BY = ['id', 'amount', 'status', 'paid_at', 'created_at', 'updated_at'];

    /**
     * PaymentConcrete constructor.
     */
    public function __construct(Payment $model)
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

    public function findByProviderReference(string $providerReference): ?Payment
    {
        return $this->model->newQuery()
            ->where('provider_reference', $providerReference)
            ->first();
    }

    public function findByProviderOrderId(string $providerOrderId): ?Payment
    {
        return $this->model->newQuery()
            ->where('provider_order_id', $providerOrderId)
            ->first();
    }

    public function updateStatus(Payment $payment, PaymentStatusEnum $status, array $attributes = []): Payment
    {
        return $this->update($payment, array_merge($attributes, [
            'status' => $status->value,
        ]));
    }
}
