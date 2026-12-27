<?php

namespace App\Repositories\Concretes;

use App\Models\CompanyCommissionPlan;
use App\Repositories\Contracts\CompanyCommissionPlanContract;

class CompanyCommissionPlanConcrete extends BaseConcrete implements CompanyCommissionPlanContract
{
    public function __construct(CompanyCommissionPlan $model)
    {
        parent::__construct($model);
    }
}
