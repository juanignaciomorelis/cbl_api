<?php
namespace App\Http\Services;

use Illuminate\Support\Arr;
use App\Exceptions\ContabiliumException;
use App\Models\PlanConfig;
use App\Models\PlanDeCuenta;
use App\Traits\PlanTrait;

class PlanAccountService extends Service{

    use PlanTrait;

    public function getPlanAccountByType($queryParams, $type){
        if(!Arr::exists($this->plansType(), $type)) throw new ContabiliumException('UNDEFINDED_PLAN');

        $planConfig = PlanConfig::first();

        if(!$planConfig) return [];

        if($type == "banks")
            $query = PlanDeCuenta::whereIn('IDPadre', explode(',', $planConfig->{$this->plansType($type)}))->orderBy('Codigo');
        else
            $query = PlanDeCuenta::whereIn('IDPlanDeCuenta', explode(',', $planConfig->{$this->plansType($type)}));
        
        if ($type == 'merchandise') $query = PlanDeCuenta::query()->orderBy('Codigo');

        $query->configQuery($queryParams);
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);
        
        if ($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
        
    }

}