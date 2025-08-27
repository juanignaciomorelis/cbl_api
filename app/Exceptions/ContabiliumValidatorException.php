<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Validation\ValidationException;

class ContabiliumValidatorException extends Exception
{
    public function __construct(public Object $validation, public $errors = []){}

    protected function map($request){
        $module = $this->module($request);

        $errors = (new ValidationException($this->validation))->errors();
        
        foreach($this->validation->failed() as $field => $rule){
            $listError = [];
            $errorsItems = [];
            $i = 0;
            foreach($rule as $keyRule => $valueRule){
                
                $errorsItems[] = array_merge($listError, [
                    "code" => $module."_".config("validation.{$keyRule}") ?? $keyRule, 
                    "message" => config("exceptions.".$module."_".config("validation.{$keyRule}"))]);
                ++$i;
            }
            $this->errors[$field] = $errorsItems;
        }
    }

    public function render($request){

        $this->map($request);
        return response()->json($this->errors, 400);
    }

    private function module($request){
        if($request->is('api/concepts*') || $request->is('api/products*') || $request->is('api/services*') || $request->is('api/combos*') || 
           $request->is('api/variants*') || $request->is('api/step*'))
            return "CONCEPT";
        if($request->is('api/treasury*'))
            return "ENTITY";
        if($request->is('api/labels'))
            return "LABEL";
        if($request->is('api/budgets*'))
            return "BUDGET";
        if ($request->is('api/bulkimport*')) 
            return 'BULKIMPORT';
        if ($request->is('api/users*')) 
            return 'USER'; 
    }
}