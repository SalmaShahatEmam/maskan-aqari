<?php

namespace App\Repositories\Concretes;

use App\Models\Faq;
use App\Repositories\Contracts\FaqContract;

class FaqConcrete extends BaseConcrete implements FaqContract
{
    public function __construct(Faq $model)
    {
        parent::__construct($model);
    }
}
