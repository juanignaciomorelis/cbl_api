<?php

namespace App\Traits;

use App\Providers\Addons\Facades\JWTAuth;
use App\Utilities\DateParser;
use DateTime;

trait CheckPlanTrait
{

    /**
     * Check if the plan is active.
     *
     * @return bool
     */
    public function expiredPlan(): bool
    {
        return DateParser::lt(DateParser::parse(JWTAuth::planEndDate()), new DateTime);
    }
}
