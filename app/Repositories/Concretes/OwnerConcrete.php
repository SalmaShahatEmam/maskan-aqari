<?php

namespace App\Repositories\Concretes;

use App\Models\Owner;
use App\Repositories\Contracts\OwnerContract;

class OwnerConcrete extends BaseConcrete implements OwnerContract
{
    public function __construct(Owner $model)
    {
        parent::__construct($model);
    }
}
