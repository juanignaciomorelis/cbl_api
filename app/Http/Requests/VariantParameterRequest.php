<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class VariantParameterRequest extends FormRequest
{
    public function authorize()
    {
        if (!is_numeric($this->route('variant')) || $this->route('variant') > 2147483647)  
            throw new ContabiliumException("ENTITY_NOT_FOUND");

        if(!(JWTAuth::hasRole('CUSTOMERS_SALES') || JWTAuth::hasPermission([38,39])) || JWTAuth::hasPlan("Basic")) 
            throw new ContabiliumException('UNAUTHORIZED'); 

        return true;
    }


    public function rules()
    {
        return[
            //
        ];
    }



    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

}