<?php

namespace App\Repositories\Concretes;

use App\Models\Broker;
use App\Repositories\Contracts\BrokerContract;

class BrokerConcrete extends BaseConcrete implements BrokerContract
{
    public function __construct(Broker $model)
    {
        parent::__construct($model);
    }
}
