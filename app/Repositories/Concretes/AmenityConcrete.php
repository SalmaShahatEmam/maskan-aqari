<?php

namespace App\Repositories\Concretes;

use App\Models\Amenity;
use App\Repositories\Contracts\AmenityContract;

class AmenityConcrete extends BaseConcrete implements AmenityContract
{
    public function __construct(Amenity $model)
    {
        parent::__construct($model);
    }
}
