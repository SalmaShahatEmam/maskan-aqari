<?php

namespace App\Repositories\Concretes;

use App\Models\Property;
use App\Repositories\Contracts\PropertyContract;

class PropertyConcrete extends BaseConcrete implements PropertyContract
{
    public function __construct(Property $model)
    {
        parent::__construct($model);
    }
}
