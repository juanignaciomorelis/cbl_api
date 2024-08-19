<?php

namespace App\Repositories\Mongo;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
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
        //Harcodeo las pruebas
        //return UserLimitations::where('userId', $this->userId)->first();
        return UserLimitations::where('userId', $this->userId)->first();
    }


    public function addLimitationUsage(string $limitation, int $usage = 1){
        //¿Agregar logica de creacion? Si.
        if(!$query = $this->getLimitations()) exit;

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
                $limitations[$key] = [
                    'max' => $value['max'],
                    "totals" => [
                        $this->date => 0
                    ]
                ];
            } else {
                $limitations[$key] = $value;
            }
        }

        return UserLimitations::create([
            'userId' => $this->userId,
            'limitations' => $limitations,
        ]);

        /* Es mejor un json o el foreach?
        return UserLimitations::create([
            'userId' => $this->userId,
            'limitations' => [
                "invoice" => [
                    "max" => $plan->limitations['invoice']['max'],
                    "totals" => [
                        $this->date => 0
                    ]
                ],
                "integrations" => [
                    "max" =>  $plan->limitations['integrations']['max'],
                    "totals" => [
                        $this->date => 0
                    ]
                ],
                "publications" => [
                    "max" => $plan->limitations['publications']['max'],
                    "totals" => [
                        $this->date => 0
                    ]
                ],
                "skus" => [
                    "max" => $plan->limitations['skus']['max'],
                    "totals" => [
                        $this->date => 0
                    ]
                ],
                "cuits" => [
                    "max" => $plan->limitations['cuits']['max'],
                    "totals" => [
                        $this->date => 0
                    ]
                ],
                "salesPoints" => [
                    "max" => $plan->limitations['salesPoints']['max'],
                    "totals" => [
                        $this->date => 0
                    ]
                ],
                "additionalUsers" => [
                    "max" => $plan->limitations['additionalUsers']['max'],
                    "totals" => [
                        $this->date => 0
                    ]
                ],
            ]
        ]);
        */
    }

    public function getPlanLimitation(int $planId) {
        return PlanLimitations::where('planId', $planId)->first();
    }
}