<?php

namespace App\Repositories\Mongo;

use App\Exceptions\ContabiliumException;
use App\Models\UserLimitations;
use App\Models\PlanLimitations;
use App\Providers\Addons\Facades\JWTAuth;

class LimitationsMongoRepository {

    private int $userId;
    private string $country;
    private string $date;
    
    public function __construct(int $userId, string $country) {
        $this->userId = $userId;
        $this->country = $country;
        $this->date = date('Y-m');
    }

    public function getLimitations() {
        
        $q = UserLimitations::where([['userId', $this->userId],['country', $this->country]])->whereNull('inactive')->first();

        if ($q){
            $this->updateTotalsMounth($q);
            $this->sanatize($q);
        }

        
        return $q;
    }
    
    public function addLimitationUsage(string $limitation, $planId, int $usage = 1, $changeTotal = false){
        //Se agrega una validación para evitar que actualice si no es freemium
        if (!$changeTotal && !isset(config('limitations.plans')[$planId])) return 200;
        
        if(!$query = $this->getLimitations()) $query = $this->createUserLimitation($planId);

        $limitations = $query->limitations;
        throw_if(!isset($limitations[$limitation]['max']), new ContabiliumException('LIMITATION_INCORRECT_PARAM'));

        $isMonthly = $limitations[$limitation]['isMonthly'];
        if ($isMonthly){
            !isset($limitations[$limitation]['totals'][$this->date]) ? $limitations[$limitation]['totals'][$this->date] = $usage
                                                                     : $limitations[$limitation]['totals'][$this->date]+= $usage;
        } else {
            $limitations[$limitation]['totals'] += $usage;
        }

        $count = $isMonthly ? $limitations[$limitation]['totals'][$this->date] : $limitations[$limitation]['totals'];
        throw_if(($count > $limitations[$limitation]['max']) && !$changeTotal, new ContabiliumException("LIMITATIONS_MAX_USAGE"));

        $query->limitations = $limitations;

        $query->save();

        if (!$changeTotal) {
            return $isMonthly ? $query->limitations[$limitation]['totals'][$this->date] : $query->limitations[$limitation]['totals'];
        }
    }

    public function createUserLimitation(int $planId){
        //Si no existe el plan o no es arg crea uno default
        if ($this->country != 'ar' || !$plan = $this->getPlanLimitation($planId)) $plan = $this->getPlanLimitation(0);
        
        $limitations = [];
        foreach ($plan->limitations as $key => $value) {
            if (is_array($value)) {
                if (isset($value['max'])){
                    $limitations[$key] = [
                        'isMonthly' => $value['isMonthly'],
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

        $q = UserLimitations::create(
            (!is_null(JWTAuth::parentId()) ? ['parentId' => (int)JWTAuth::parentId()] : []) +
            [
                'userId' => $this->userId,
                'country' => $this->country,
                'planId' => $planId,
                'limitations' => $limitations,
            ]
        );

        $this->sanatize($q);

        return $q;
    }

    public function getPlanLimitation(int $planId) {
        return PlanLimitations::where('planId', $planId)->first();
    }


    public function getLimitationUsages(string $limitation){
       //Siempre retorna 100 usos si el country es distinto a ARG
        if ($this->country != 'ar') return 100;
       
        if (!$q = UserLimitations::where([['userId', $this->userId],['country', $this->country]])->select('limitations.'.$limitation)->first()){
           //Si el usuario no tiene limitaciones, se le harcodea la cantidad de usos maximos.
            return 2147483647;
       }
       throw_if(!isset($q->limitations[$limitation]['max']), new ContabiliumException('LIMITATION_INCORRECT_PARAM'));

        $max = $q->limitations[$limitation]['max'] ?? 0;
        $uses = $q->limitations[$limitation]['isMonthly'] ? $q->limitations[$limitation]['totals'][$this->date] : $q->limitations[$limitation]['totals'];
        return max(0,$max - $uses);
    }


    public function subtractLimitationUsage(string $limitation, int $planId, int $usage = 1) {
        //Se agrega una validación para evitar que actualice si no es freemium
        if (!isset(config('limitations.plans')[$planId])) return 200;

        if(!$query = $this->getLimitations()) $query = $this->createUserLimitation($planId);
        $limitations = $query->limitations;

        throw_if(($usage > $limitations[$limitation]['max']),new ContabiliumException("LIMITATIONS_MAX_USAGE"));

        $isMonthly = $limitations[$limitation]['isMonthly'];

        if ($isMonthly){
            $count = isset($limitations[$limitation]['totals'][$this->date])
                        ? isset($limitations[$limitation]['totals'][$this->date])
                        : 0;

            if ($count > 0) {
                $totals = $limitations[$limitation]['totals'][$this->date] - $usage;
                $limitations[$limitation]['totals'][$this->date] = $totals > 0 ? $totals : 0;
            }

        } else {
            if ($limitations[$limitation]['totals'] > 0) {
                $totals = $limitations[$limitation]['totals'] - $usage;
                $limitations[$limitation]['totals'] = $totals > 0 ? $totals : 0;
            }
        }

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
        if (!$q = UserLimitations::where([['userId', $this->userId],['country', $this->country]])->select('limitations.'.$limitation)->first())
            $q = $this->createUserLimitation(JWTAuth::plan());
        
        
        return $q->limitations[$limitation];
    }
    
    public function changePlanAccessLimitation($planId, $restartTotals){
        
        $mongoUserLimitation = UserLimitations::where([['userId', $this->userId],['country', $this->country]])->first();
        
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
        $mongoUserLimitation = UserLimitations::where([['userId', $this->userId],['country', $this->country]])->first();
        $userLimitations = $mongoUserLimitation->limitations;
        $userLimitations['salesPoints']['totals'] = $total;
        $mongoUserLimitation->limitations = $userLimitations;
        $mongoUserLimitation->save();
    }
    
    public function inactivateCuits($total){
        $mongoUserLimitation = UserLimitations::where([['userId', $this->userId],['country', $this->country]])->first();
        $userLimitations = $mongoUserLimitation->limitations;
        $userLimitations['cuits']['totals'] = $total;
        $mongoUserLimitation->limitations = $userLimitations;
        $mongoUserLimitation->save();
    }
    
    public function synchronizeLimitations($limitationType, $totalCount, $planId){

        $limitation = $this->getSpecificLimitation($limitationType);

        $userLimitationQuery = UserLimitations::where([['userId', $this->userId],['country', $this->country]])->first();

        $userLimitation = $userLimitationQuery->limitations;

        if ($limitation['isMonthly'])
            $userLimitation[$limitationType]['totals'][$this->date] = $totalCount != $limitation['totals'][$this->date] ? $totalCount : $limitation['totals'][$this->date];
        else
            $userLimitation[$limitationType]['totals'] = $totalCount != $limitation['totals'] ? $totalCount : $limitation['totals'];

        $userLimitationQuery->limitations = $userLimitation;

        $userLimitationQuery->save();

    }

    private function familyTotalsCount() {
        $id = JWTAuth::parentId() ?? $this->userId;
        
        $query = UserLimitations::where([['userId', (int)$id],['country', $this->country]])->orWhere('parentId', (int)$id)->whereNull('inactive');

        if ($query->count() <= 1) return null;
        
        $query->select([
            'limitations.invoice.totals',
            'limitations.integrations.totals',
            'limitations.publications.totals',
            'limitations.skus.totals',
            'limitations.cuits.totals',
            'limitations.salesPoints.totals',
            'limitations.additionalUsers.totals'
        ]);

        $totals = [];

        $query->each(function ($q) use (&$totals) {
            foreach ($q->limitations as $key => $value){
                if (is_array($value['totals'])){
                    $n = $value['totals'][$this->date] ?? 0;

                    $totals[$key]['totals'][$this->date] = isset($totals[$key]['totals'])
                        ? $totals[$key]['totals'][$this->date] + $n
                        : $totals[$key]['totals'][$this->date] = $n;
                    
                } else {
                    $totals[$key]['totals'] = isset($totals[$key]['totals'] )
                        ? $totals[$key]['totals'] + $value['totals']
                        : $value['totals'];
                }
            }
        });

        return $totals;
    }

    private function sanatize(&$q) : void {
        if ($familyTotals = $this->familyTotalsCount())
            $q->limitations = array_replace_recursive((array)$q->limitations ?? [], $familyTotals);
    }
}