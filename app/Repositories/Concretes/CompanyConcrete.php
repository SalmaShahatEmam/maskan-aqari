<?php

namespace App\Repositories\Concretes;

use App\Models\Company;
use App\Repositories\Contracts\CompanyContract;

class CompanyConcrete extends BaseConcrete implements CompanyContract
{
    public function __construct(Company $model)
    {
        parent::__construct($model);
    }
}
