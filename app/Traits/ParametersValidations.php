<?php
namespace App\Traits;

use Illuminate\Support\Arr;
use App\Exceptions\ContabiliumException;

trait ParametersValidations{


    public function __construct(public $map = null){
        $this->map = require(app_path("Validations/{$this->entity}.php"));
    }

    public function checkType(){

        if(!in_array($this->query()["type"], $this->map["params"]["type"]["accept"]))
            $this->error("PARAMETER_VALUE_NOT_ALLOWED");
    }

    private function error($code){
        throw new ContabiliumException($code);
    }
}
