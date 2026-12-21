<?php

namespace App\Repositories\Concretes;

use App\Models\OrderItem;
use App\Repositories\Contracts\OrderItemContract;

class OrderItemConcrete extends BaseConcrete implements OrderItemContract
{
    /**
     * OrderItemConcrete constructor.
     */
    public function __construct(OrderItem $model)
    {
        parent::__construct($model);
    }
}
