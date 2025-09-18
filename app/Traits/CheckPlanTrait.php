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
        
        // Si el plan está vencido, verificar si aún está en período de gracia
        if ($planEndDate->isPast()) {
            // Si el plan está vencido, conceder 14 días de gracia desde la fecha de expiración
            $graceEndDate = $planEndDate->copy()->addDays(14);
            return $now->isAfter($graceEndDate);
        }
        
        // Si el plan no está vencido, usar la lógica normal
        $graceEndDate = $planEndDate->copy()->addDays($graceDays);
        return $now->isAfter($graceEndDate);
    }
}