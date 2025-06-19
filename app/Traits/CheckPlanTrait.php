<?php

namespace App\Traits;

use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use App\Exceptions\ContabiliumException;

trait CheckPlanTrait
{
    public function expiredPlan(bool $returnBool = false)
    {
        $expiredPlan = false;

        if (Carbon::instance(JWTAuth::planEndDate())->lessThan(Carbon::now())) {
            $expiredPlan = true;
        }

        return $expiredPlan;
    }
}