<?php

namespace App\Traits;

use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use App\Exceptions\ContabiliumException;

trait CheckPlanTrait
{
    public function expiredPlan()
    { 
        return Carbon::instance(JWTAuth::planEndDate())->lessThan(Carbon::now());
    }
}