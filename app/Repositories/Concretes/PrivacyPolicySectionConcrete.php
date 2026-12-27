<?php

namespace App\Repositories\Concretes;

use App\Models\PrivacyPolicySection;
use App\Repositories\Contracts\PrivacyPolicySectionContract;

class PrivacyPolicySectionConcrete extends BaseConcrete implements PrivacyPolicySectionContract
{
    public function __construct(PrivacyPolicySection $model)
    {
        parent::__construct($model);
    }
}
