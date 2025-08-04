<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumValidatorException;

class CalculateRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
         return [
            'price'         => ['required', 'numeric', 'min:0', 'decimal:0,3'],
            'iva'           => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,1'],
            'profitability' => ['nullable', 'integer', 'min:0'],
            'whitiva'       => ['required', 'boolean']
        ];
    }
    
    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
    
    private function ivaByCountry(){
        if(JWTAuth::country() == "ar") return config('iva.ar');
        if(JWTAuth::country() == "cl") return config('iva.cl');
        if(JWTAuth::country() == "uy") return config('iva.uy');
        if(JWTAuth::country() == "py") return config('iva.py');
    }
}