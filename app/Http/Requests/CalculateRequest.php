<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class CalculateRequest extends FormRequest
{
    private $uri;

    public function authorize()
    {
        return true;
    }

    public function prepareForValidation()
    {
        if (stristr($this->route()->uri, 'finalprice')) {
            $this->uri = 'finalprice';
        }
        
        if (stristr($this->route()->uri, 'profitability')) {
            $this->uri = 'profitability';
        }
    }

    public function rules()
    {
        return match($this->uri){
            'finalprice'   => $this->financialprice(),
            'profitability'    => $this->profitability()
        };
    }
    
    public function financialprice() 
    {
        return [
            'price'   => ['required', 'numeric', 'min:0', 'decimal:0,3'],
            'iva'     => ['required', 'numeric', 'min:0', 'decimal:0,3'],
            'whitiva' => ['required', 'boolean']
        ];
    }
    
    public function profitability() 
    {
       return [
            'price'         => ['required', 'numeric', 'min:0', 'decimal:0,3'],
            'profitability' => ['required', 'numeric', 'min:0', 'decimal:0,3']
        ]; 
    }
    
    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}