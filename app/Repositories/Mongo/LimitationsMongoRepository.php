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
    private int|null $parentId;

    private array $relatedUses;

    private bool $epagos;
    
    public function __construct(int $userId, string $country, $epagos = false) {
        $this->epagos = $epagos;
        $this->userId = $userId;
        $this->country = $country;
        $this->parentId = $epagos ? null : JWTAuth::parentId();
        $this->date = date('Y-m');
    }

    /*
     * Este metodo sirve para traer una limitacion forzando un usuario, por ejemplo usuario empresa hija
     */
    public function getLimitationWithUserId($userId = null)
    {
        return $query = UserLimitations::where([['userId', $userId ?? $this->userId],['country', $this->country]])->first();
    }

    public function getLimitations($created = false, $onlyUser = false) {
        $id = $this->parentId ?? $this->userId;
        $this->relatedUses = [];
    
        $getUser = UserLimitations::where([['userId', (int)$this->userId],['country', $this->country]])->first();
        if (!$getUser) return $getUser;

        //Si existe y no es llamado desde la creación actualizo el mes
        if ($getUser && !$created) {
            $this->sanatizeParentId($getUser);
            $this->updateTotalsMounth($getUser);
            $getUser->refresh();
        }

        $query = UserLimitations::where(function($q) use ($id) {
            $q->where([['userId', (int)$id], ['country', $this->country]])
            ->orWhere([['parentId', (int)$id], ['country', $this->country]]);
        })
        ->whereNull('inactive');
        
        //Si solo hay un objeto lo retorno
        if ($query->count() === 1) return $getUser;
    
        //Selecciono solo los contadores cuando hay mas de un objeto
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
        
        //Recorro los objetos para sumar los usos entre si
        $query->each(function ($q) use (&$totals) {
            foreach ($q->limitations as $key => $value) {
                if (is_array($value['totals'])) {
                    $n = $value['totals'][$this->date] ?? 0;
                    $totals[$key]['totals'][$this->date] = ($totals[$key]['totals'][$this->date] ?? 0) + $n;
                } else {
                    $totals[$key]['totals'] = ($totals[$key]['totals'] ?? 0) + $value['totals'];
                }
            }
        });
    
        //Inserto la suma de los valores relacionados en el objeto del usuario actual o lo guardo para el contador
        if ($onlyUser) $this->relatedUses = $totals;
        else $getUser->limitations = array_replace_recursive((array) $getUser->limitations ?? [], $totals);
    
        return $getUser;
    }
    
    public function addLimitationUsage(string $limitation, int $planId, int $usage = 1, bool $changeTotal = false, bool $isChildUserCreate = false){
        //Se agrega una validación para evitar que actualice si no es freemium
        if (!$changeTotal && !isset(config('limitations.plans')[$planId])) return 200;
        
        if(!$query = $this->getLimitations(false, true)) $query = $this->createUserLimitation($planId);

        $limitations = $query->limitations;
        throw_if(!isset($limitations[$limitation]['max']), new ContabiliumException('LIMITATION_INCORRECT_PARAM'));

        $isMonthly = $limitations[$limitation]['isMonthly'];

        //Agrego los usos relacionados (Padres e hijos)
        $relatedUses = 0;
        if ($this->relatedUses) {
            if ($isMonthly) $relatedUses  = $this->relatedUses[$limitation]['totals'][$this->date] ?? 0;
            else $relatedUses = $this->relatedUses[$limitation]['totals'] ?? 0;

            //Verifico que no este pasado del maximo
            throw_if(!$isChildUserCreate && ($relatedUses > $limitations[$limitation]['max']) && !$changeTotal, new ContabiliumException("LIMITATIONS_MAX_USAGE"));

            //Quito la cantidad actual a los usos relacionados
            if ($isMonthly) $relatedUses = $relatedUses - $limitations[$limitation]['totals'][$this->date];
            else $relatedUses = $relatedUses - $this->relatedUses[$limitation]['totals'];
        }

        if ($isMonthly){
            !isset($limitations[$limitation]['totals'][$this->date]) ? $limitations[$limitation]['totals'][$this->date] = $usage
                                                                     : $limitations[$limitation]['totals'][$this->date]+= $usage;
        } else {
            $limitations[$limitation]['totals'] += $usage;
        }

        //Validacion para no pasarnos del maximo
        $count = $isMonthly ? $limitations[$limitation]['totals'][$this->date] : $limitations[$limitation]['totals'];
        $count = $relatedUses + $count;
        throw_if(!$isChildUserCreate && ($count > $limitations[$limitation]['max']) && !$changeTotal, new ContabiliumException("LIMITATIONS_MAX_USAGE"));

        $query->limitations = $limitations;

        $query->save();

        if (!$changeTotal) {
            return $isMonthly ? $query->limitations[$limitation]['totals'][$this->date] : $query->limitations[$limitation]['totals'];
        }
    }

    public function createUserLimitation(int $planId, $userId = null){

        $limitationSearch = UserLimitations::where([['userId', $userId ?? $this->userId], ['country', $this->country]])->first();
        
        if($limitationSearch) return $userId ? $limitationSearch : $this->getLimitations(true);
        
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
        
        $parentId = $userId ? $this->userId : $this->parentId;

        $limitations['cuits']['totals'] = $parentId ? 0 : 1;
        
        //Nos aseguramos de que si es una empresa padre no ponga el cuit en 0
        if (!is_null($userId) && $userId == $this->userId) $limitations['cuits']['totals'] = 1;

        $limitations['salesPoints']['totals'] = 1;

        $object = UserLimitations::create(
            (($parentId && ($userId != $this->userId)) ? ['parentId' => (int)$parentId] : []) +
            [
                'userId' => $userId ?? $this->userId,
                'country' => $this->country,
                'planId' => $planId,
                'limitations' => $limitations,
            ]
        );

        return $userId ? $object : $this->getLimitations(true);
    }

    public function getPlanLimitation(int $planId) {
        return PlanLimitations::where('planId', $planId)->first();
    }


    public function getLimitationUsages(string $limitation){
       //Siempre retorna 100 usos si el country es distinto a ARG
        if ($this->country != 'ar') return 100;

        //Si el usuario no tiene limitaciones, se le harcodea la cantidad de usos maximos.
        if (!$q =  $this->getLimitations()) return 2147483647;

       throw_if(!isset($q->limitations[$limitation]['max']), new ContabiliumException('LIMITATION_INCORRECT_PARAM'));

        $max = $q->limitations[$limitation]['max'] ?? 0;
        $uses = $q->limitations[$limitation]['isMonthly'] ? $q->limitations[$limitation]['totals'][$this->date] : $q->limitations[$limitation]['totals'];
        return max(0,$max - $uses);
    }


    public function subtractLimitationUsage(string $limitation, int $planId, int $usage = 1) {
        //Se agrega una validación para evitar que actualice si no es freemium
        if (!isset(config('limitations.plans')[$planId])) return 200;

        if(!$query = $this->getLimitations(false, true)) $query = $this->createUserLimitation($planId);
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
            if (isset($limitation['totals']) && is_array($limitation['totals']) && empty($limitations[$key]['totals'][$this->date])){
                $limitations[$key]['totals'][$this->date] = 0;
                $update = true;
            }
        }

        if ($update){
            $q->limitations = $limitations;
            $q->save();
        }
    }

    public function getSpecificLimitation(string $limitation, $userId = null){
        if (!$q = UserLimitations::where([['userId', $userId ?? $this->userId],['country', $this->country]])->select('limitations.'.$limitation)->first())
            $q = $this->createUserLimitation(JWTAuth::plan(), $userId);
        
        
        return $q->limitations[$limitation];
    }
    
    public function changePlanAccessLimitation($planId, $restartTotals, $userId = null, $parentId = null){
        $id = $userId ?? $this->userId;
        if ($this->epagos) $this->parentId = $parentId;
        
        $mongoUserLimitation = UserLimitations::where([['userId', $id],['country', $this->country]])->first();
        
        if ($mongoUserLimitation) {
            $action = $this->UpdateUserLimitation($planId, $mongoUserLimitation, $restartTotals, $userId);
        } else {
            $action = $this->createUserLimitation($planId, $userId);
        }

        return $action;
    }
    
    private function UpdateUserLimitation($planId, $mongoUserLimitation, $restartTotals = false, $userId = null){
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
        $mongoUserLimitation->planId = $planId;
        
        $mongoUserLimitation->save();

        return [
            'userId' => $userId ?? $this->userId,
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
    
    public function synchronizeLimitations($limitationType, $totalCount, $userId, $planId){
        if ($userLimitationQuery = UserLimitations::where([['userId', $userId], ['country', $this->country]])->first()) $this->updateTotalsMounth($userLimitationQuery);
        else $userLimitationQuery = $this->createUserLimitation($planId, $userId);

        $userLimitation = $userLimitationQuery->limitations;

        if ($limitationType == 'inactive') {
            $userLimitationQuery->$limitationType = true;
        } else {
            $limitation = $this->getSpecificLimitation($limitationType, $userId);

            if ($limitation['isMonthly']){
                $userLimitation[$limitationType]['totals'][$this->date] = $totalCount != $limitation['totals'][$this->date] ? $totalCount : $limitation['totals'][$this->date];
            } else {
                $userLimitation[$limitationType]['totals'] = $totalCount != $limitation['totals'] ? $totalCount : $limitation['totals'];
            }

            $userLimitationQuery->limitations = $userLimitation;
        }
        
        $userLimitationQuery->save();
    }

    private function sanatizeParentId($q) : void {
        if ($this->parentId && !$q->parentId) $q->update(['parentId' => $this->parentId]);
    }
}