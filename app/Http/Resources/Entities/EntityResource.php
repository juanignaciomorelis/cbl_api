<?php

namespace App\Http\Resources\Entities;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Resources\Json\JsonResource;

class EntityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        
        $map = [];
        $resource = parent::toArray($request);
        
        if($request?->net){
            $map = $this->mapNet();
            $resource = $this->mapResource($map);
            return $resource;
        }

        $map = $this->map();
        $resource = $this->mapResource($map);
        return $resource;
    }

    private function mapResource(array $map){
        $resource = collect([]);

        foreach($map as $key => $value){
            if(is_array($value)){
                $resource = $this->mapRelations($resource, $value, $key);
                continue;
            }
            if(JWTAuth::accountPlan() && $this->bankAccountPlan && $key == "IDPlanDeCuenta"){
                $resource->put("accountPlanId", $this->bankAccountPlan?->IDPlanDeCuenta);
                continue;    
            }

            $resource->put($value, $this->{$key});
        }

        return $resource->toArray();
    }

    private function mapRelations(Collection $resource, array $relation, string $key) : Collection{
        foreach($relation as $relationKey => $relationValue){
            if(is_array($relationValue)){
                $key = "$key.$relationKey";
                $resource = $this->mapRelations($resource, $relationValue, $key);
            }else{
                $keys = explode('.',$key);
                
                $value = $this;
                foreach($keys as $keyFinal){
                    $value = $value[$keyFinal];
                }
                
                $resource->put($relationValue, $value->$relationKey);
            }
        }
        return $resource;
    
    }

    private function map() : array{
        $map = require(app_path("Validations/entities.php"));
        return array_merge($map['map'] ?? [], $map['aditional-map'] ?? []);
    }

    private function mapNet() : array{
        $map = require(app_path("Validations/entities.php"));
        return $map['net'] ?? [];
    }
}
