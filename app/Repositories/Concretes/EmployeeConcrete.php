<?php

namespace App\Repositories\Concretes;

use App\Models\Employee;
use App\Repositories\Contracts\EmployeeContract;

class EmployeeConcrete extends BaseConcrete implements EmployeeContract
{
    public function __construct(Employee $model)
    {
        parent::__construct($model);
    }
}
