<?php

namespace App\Repositories\Concretes;

use App\Models\Governorate;
use App\Repositories\Contracts\GovernorateContract;

class GovernorateConcrete extends BaseConcrete implements GovernorateContract
{
    public function __construct(Governorate $model)
    {
        parent::__construct($model);
    }
}
