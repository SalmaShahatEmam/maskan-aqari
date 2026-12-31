<?php

namespace App\Repositories\Concretes;

use App\Models\EmployeePhoneChangeRequest;
use App\Repositories\Contracts\EmployeePhoneChangeRequestContract;

class EmployeePhoneChangeRequestConcrete extends BaseConcrete implements EmployeePhoneChangeRequestContract
{
    public function __construct(EmployeePhoneChangeRequest $model)
    {
        parent::__construct($model);
    }
}
