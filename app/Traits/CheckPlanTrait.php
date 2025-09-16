<?php

namespace App\Traits;

use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use App\Exceptions\ContabiliumException;

trait CheckPlanTrait
{
    public function expiredPlan()
    { 
        $planEndDate = Carbon::instance(JWTAuth::planEndDate());
        $now = Carbon::now();
        
        // Verificar si el usuario tiene débito automático activo
        if (JWTAuth::decode()->automatic_debit) {
            // Obtener días de gracia desde variable de entorno, por defecto 15 días
            $graceDays = (int) env('AUTOMATIC_DEBIT_GRACE_DAYS', 15);
            
            // Aplicar días de gracia al plan
            $planEndDateWithGrace = $planEndDate->copy()->addDays($graceDays);
            
            return $planEndDateWithGrace->lessThan($now);
        }
        
        return $planEndDate->lessThan($now);
    }
}