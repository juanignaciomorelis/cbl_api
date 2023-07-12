<?php
namespace App\Traits;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use App\Exceptions\ContabiliumException;

trait ParametersValidations{


    public function __construct(public $map = null){
        if ($this->entity){
            $this->map = require(app_path("Validations/{$this->entity}.php"));
        };
        if($this->map)
            $this->map = require(app_path("Validations/{$this->entity}.php"));
    }

    public function checkType(){
        if(!in_array($this->query()["type"], $this->map["params"]["type"]["accept"]))
            $this->error("PARAMETER_VALUE_NOT_ALLOWED");
    }

    public function checkRouteParameterIn($parameter, array $rule){
        if($this->route($parameter) ?? null){
            if(!in_array($this->route($parameter), $rule)) $this->error("PARAMETER_VALUE_NOT_ALLOWED");
        }
    }

    public function checkSelect(){
        if($this->select ?? null) {
            $select = Str::of($this->query()["select"])->explode(",");
            $diff = $select->diff($this->map["select"]);

            if($diff->count() > 0)
                $this->error("PARAMETER_VALUE_NOT_ALLOWED");
            
            $map = array_flip(array_merge($this->map['map'], $this->map['aditional-map'] ?? []));
            $items = [];

            foreach($select as $item){
                if($map[$item] ?? null){
                    $items[] = $map[$item];
                }
            }
            $this->merge(['select' => $items]);
        }
    }

    public function checkDistinct(){ 
        if($this->distinct ?? null){
            $distinct = Str::of($this->distinct)->explode(":");
            if(!in_array($distinct[0], $this->map["distinct"])) $this->error("PARAMETER_VALUE_NOT_ALLOWED");
        
            $map = array_flip(array_merge($this->map['map'], $this->map['aditional-map'] ?? []));
            
            if($map[$distinct[0]] ?? null){
                
                $distinct[0] = $map[$distinct[0]];
            }

            $this->merge(["distinct" => implode(':',$distinct->toArray())]);
        }
    }

    public function checkRouteParameterInteger($parameter){
        if($this->route()->parameter($parameter) ?? null){
            if(!filter_var($this->route()->parameter($parameter), FILTER_VALIDATE_INT))
                throw new ContabiliumException("ENTITY_NOT_FOUND");    
            if($this->route()->parameter($parameter)  > 2147483647)
                throw new ContabiliumException("ENTITY_NOT_FOUND");
        }
    }

    private function error($code){
        throw new ContabiliumException($code);
    }
}
