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


    public function addLimitationUsage(string $limitation, $planId, int $usage = 1){
        if(!$query = $this->getLimitations()) $query = $this->createUserLimitation($planId);

        $limitations = $query->limitations;

        if (!isset($limitations[$limitation]['totals'][$this->date])) $limitations[$limitation]['totals'][$this->date] = $usage;
        else $limitations[$limitation]['totals'][$this->date] += $usage;

        //¿Acá no deberia agregar una logica para evitar que el usuario se pase de su maximo?
        // throw_if(
        //     ($limitations[$limitation]['totals'][$this->date] > $limitations[$limitation]['max']),
        //     new ContabiliumException('MAX_LIMITATION')
        // );
        // O ¿Si un usuario se pasa del maximo deberia quedar registro?

        $query->limitations = $limitations;

        $query->save();

        //¿Que deberia devolver?
        return $query->limitations[$limitation]['totals'][$this->date];
    }


    public function createUserLimitation(int $planId){
        throw_if(!$plan = $this->getPlanLimitation(100), new ContabiliumException('LIMITATION_PLAN_ERROR'));
        
        $limitations = [];
        foreach ($plan->limitations as $key => $value) {
            if (is_array($value)) {
                if (isset($value['max'])){
                    $limitations[$key] = [
                        'max' => $value['max'],
                        "totals" => [
                            $this->date => 0
                        ]
                    ];
                } else {
                    $limitations[$key] = $value;
                }
            } else {
                $limitations[$key] = $value;
            }
        }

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

        $max = $q?->limitations[$limitation]['max'] ?? 0;
        $uses = $q?->limitations[$limitation]['totals'][$this->date] ?? 0;
        return $max - $uses;
    }

    public function subtractLimitationUsage(string $limitation, int $planId, int $usage = 1) {
        if(!$query = $this->getLimitations()) $query = $this->createUserLimitation($planId);
        $limitations = $query->limitations;

        if (isset($limitations[$limitation]['totals'][$this->date])) $limitations[$limitation]['totals'][$this->date] -= $usage;
        throw_if(($limitations[$limitation]['totals'][$this->date] < 0), new ContabiliumException('MIN_LIMITATION'));

        $query->limitations = $limitations;
        $query->save();

        return $query->limitations[$limitation]['totals'][$this->date];
    }

    private function updateTotalsMounth($q){
        if (!isset($q->limitations['skus']['totals'][$this->date])){
            $limitations = $q->limitations;
            foreach ($limitations as $key => $limitation) {
                if (isset($limitation['totals']) && is_array($limitation['totals'])) $limitations[$key]['totals'][$this->date] = 0;
            }

            $q->limitations = $limitations;
            $q->save();
        }
    }

    public function getSpecificLimitation(string $limitation){
        return UserLimitations::where('userId', $this->userId)->select('limitations.'.$limitation)->first();
    }
}