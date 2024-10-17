<?php

namespace App\Repositories\Mongo;

use App\Exceptions\ContabiliumException;
use App\Models\UserLimitations;
use App\Models\PlanLimitations;

class LimitationsMongoRepository {

    private int $userId;
    private string $date;
    
    public function __construct(int $userId) {
        $this->userId = $userId;
        $this->date = date('Y-m');
    }

    public function getLimitations() {
        $q = UserLimitations::where('userId', $this->userId)->first();
        
        if ($q) $this->updateTotalsMounth($q);
        return $q;
    }
    
    public function addLimitationUsage(string $limitation, $planId, int $usage = 1, $changeTotal = false){

        //Se agrega una validación para evitar que actualice si no es freemium
        if (!$changeTotal && !isset(config('limitations.plans')[$planId])) return 200;

        if(!$query = $this->getLimitations()) $query = $this->createUserLimitation($planId);

        $limitations = $query->limitations;

        $isMonthly = is_array($limitations[$limitation]['totals']);
        if ($isMonthly){
            !isset($limitations[$limitation]['totals'][$this->date]) ? $limitations[$limitation]['totals'][$this->date] = $usage
                                                                     : $limitations[$limitation]['totals'][$this->date]+= $usage;
        } else {
            $limitations[$limitation]['totals'] += $usage;
        }

        //¿Acá no deberia agregar una logica para evitar que el usuario se pase de su maximo?
        $count = $isMonthly ? $limitations[$limitation]['totals'][$this->date] : $limitations[$limitation]['totals'];
        //throw_if(
        //    ($count > $limitations[$limitation]['max']) && !$changeTotal,
        //    new ContabiliumException('MAX_LIMITATION')
        //);
        // O ¿Si un usuario se pasa del maximo deberia quedar registro?

        $query->limitations = $limitations;

        $query->save();

        //¿Que deberia devolver?
        if (!$changeTotal) {
            return $isMonthly ? $query->limitations[$limitation]['totals'][$this->date] : $query->limitations[$limitation]['totals'];
        }
    }

    public function createUserLimitation(int $planId){
        //Quito el throw temporalmente para validaciones.
        //throw_if(!$plan = $this->getPlanLimitation(100), new ContabiliumException('LIMITATION_PLAN_ERROR'));

        //Si no existe el plan crea uno default
        if (!$plan = $this->getPlanLimitation($planId)) $plan = $this->getPlanLimitation(0);
        
        $limitations = [];
        foreach ($plan->limitations as $key => $value) {
            if (is_array($value)) {
                if (isset($value['max'])){
                    $limitations[$key] = [
                        'max' => $value['max'],
                        'totals' => $value['isMonthly'] ? [$this->date => 0] : 0
                    ];
                } else {
                    $limitations[$key] = $value;
                }
            } else {
                $limitations[$key] = $value;
            }
        }

        $limitations['cuits']['totals'] = 1;
        $limitations['salesPoints']['totals'] = 1;

        return UserLimitations::create([
            'userId' => $this->userId,
            'limitations' => $limitations,
        ]);
    }

    public function getPlanLimitation(int $planId) {
        return PlanLimitations::where('planId', $planId)->first();
    }


    public function getLimitationUsages(string $limitation){
       if (!$q = UserLimitations::where('userId', $this->userId)->select('limitations.'.$limitation)->first()){
           throw new ContabiliumException("ENTITY_NOT_FOUND");
       }

       $isMonthly = is_array($q->limitations[$limitation]['totals']);

        $max = $q->limitations[$limitation]['max'] ?? 0;
        $uses = $isMonthly ? $q->limitations[$limitation]['totals'][$this->date] : $q->limitations[$limitation]['totals'];
        return max(0,$max - $uses);
    }

    public function subtractLimitationUsage(string $limitation, int $planId, int $usage = 1) {
        //Se agrega una validación para evitar que actualice si no es freemium
        if (!isset(config('limitations.plans')[$planId])) return 200;

        if(!$query = $this->getLimitations()) $query = $this->createUserLimitation($planId);
        $limitations = $query->limitations;

        $isMonthly = is_array($limitations[$limitation]['totals']);
        if ($isMonthly){
            if (isset($limitations[$limitation]['totals'][$this->date])) $limitations[$limitation]['totals'][$this->date] -= $usage;
        } else {
            if ($limitations[$limitation]['totals'] > 0) $limitations[$limitation]['totals'] -= $usage;
        }
        
        //Revisar este throw
        //throw_if(($limitations[$limitation]['totals'][$this->date] < 0), new ContabiliumException('MIN_LIMITATION'));

        $query->limitations = $limitations;
        $query->save();

        return $isMonthly ? $query->limitations[$limitation]['totals'][$this->date] : $query->limitations[$limitation]['totals'];
    }

    private function updateTotalsMounth($q){
        $limitations = $q->limitations;
        $update = false;
        
        foreach ($limitations as $key => $limitation) {
            if (!isset($limitation['totals']) || !is_array($limitation['totals'])) continue;
            
            if (empty($limitations[$key]['totals'][$this->date])) {
                $limitations[$key]['totals'][$this->date] = 0;
                $update = true;
            }
        }

        if ($update){
            $q->limitations = $limitations;
            $q->save();
        }
    }

    public function getSpecificLimitation(string $limitation){
        $q = UserLimitations::where('userId', $this->userId)->select('limitations.'.$limitation)->first();
        return $q->limitations[$limitation];
    }
    
    public function changePlanAccessLimitation($planId, $restartTotals){
        
        $mongoUserLimitation = UserLimitations::where('userId', $this->userId)->first();
        
        if ($mongoUserLimitation) {
            $action = $this->UpdateUserLimitation($planId, $mongoUserLimitation, $restartTotals);
        } else {
            $action = $this->createUserLimitation($planId);
        }

        return $action;
    }
    
    private function UpdateUserLimitation($planId, $mongoUserLimitation, $restartTotals = false){
        if (!$plan = $this->getPlanLimitation($planId)) $plan = $this->getPlanLimitation(0);
        
        $limitations = $mongoUserLimitation->limitations;

        foreach ($plan->limitations as $key => $value) {
            $limitations[$key] = $value;
            if(is_array($limitations[$key]) && isset($value['isMonthly'])){
                $limitations[$key]['totals'] = !$restartTotals
                    ? $mongoUserLimitation->limitations[$key]['totals']
                    : ($value['isMonthly'] ? [$this->date => 0] : 0);
            }
        }
        
        $mongoUserLimitation->limitations = $limitations;
        
        $mongoUserLimitation->save();

        return [
            'userId' => $this->userId,
            'limitations' => $mongoUserLimitation->limitations,
        ];
    }
    
    public function inactivateSalesPoint($total){
        $mongoUserLimitation = UserLimitations::where('userId', $this->userId)->first();
        $userLimitations = $mongoUserLimitation->limitations;
        $userLimitations['salesPoints']['totals'] = $total;
        $mongoUserLimitation->limitations = $userLimitations;
        $mongoUserLimitation->save();
    }
    
    public function inactivateCuits($total){
        $mongoUserLimitation = UserLimitations::where('userId', $this->userId)->first();
        $userLimitations = $mongoUserLimitation->limitations;
        $userLimitations['cuits']['totals'] = $total;
        $mongoUserLimitation->limitations = $userLimitations;
        $mongoUserLimitation->save();
    }
}