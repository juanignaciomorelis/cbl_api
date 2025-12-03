<?php

namespace App\Traits;

use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use DateTime;
use App\Exceptions\ContabiliumException;

trait CheckPlanTrait
{
    public function expiredPlan()
    { 
        $automaticDebit = JWTAuth::decode()->automatic_debit ?? false;
        $graceDays = config($automaticDebit ? 'general.grace_days_debit' : 'general.grace_days');
        $now = Carbon::now();
        $planEndDate = Carbon::instance(JWTAuth::planEndDate());
        
        // Calcular la fecha límite usando los días de gracia configurados
        $graceEndDate = $planEndDate->copy()->addDays($graceDays);
        return $now->isAfter($graceEndDate);
    }
}