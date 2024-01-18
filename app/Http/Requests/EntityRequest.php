<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class EntityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }
    
    public function rules() {
         
        return match($this->method()){
            'POST'   => $this->store(),
            'PUT'    => $this->update(),
            'DELETE' => $this->destroy(),
            default  => $this->view()
        };

    }

    public function passedValidation(){
        
        $newMap = [];
        
        foreach(array_flip($this->map()) as $key => $value){
            if($this?->{$key} !== null){
                $newMap[$value] = $this->{$key};
            }else{
                $newMap[$value] = null;
            };
        }
        $this->request->replace([]);;
        $this->json->replace([]);
        
        $this->request->replace($newMap);
        $this->json->replace($newMap);
    
    }

    private function map() : array{
        $map = require(app_path("Validations/entities.php"));
        return $map['map'] ?? [];
    }
    
    private function getRules() : array{
        $rules = require(app_path("Validations/entities.php"));
        return $rules['rules'] ?? [];
    }

     public function view()
    {
        $this->financialIsNumeric($this->financialinstitution);
        return [
        ];
    }
    
    public function store() {
         return $this->getRules();
        
    }
    
    public function update() {

        $this->financialIsNumeric($this->financialinstitution);

        return [
            'baseBankId'     => ['required', 'integer'],
            'currencyId'     => ['required', 'integer'],
            'accountPlanId'  => $this->accountPlanRequired(),
            'enabled'        => ['required', 'boolean'],
            'accountName'    => ['required', 'string', 'max:150'],
            'initialBalance' => ['required', 'numeric'],
            'executive'      => ['nullable', 'string', 'max:200'],
            'address'        => ['nullable', 'string', 'max:300'],
            'phone'          => ['nullable', 'string', 'max:20'],
            'email'          => ['nullable', 'email:rfc,dns', 'max:200'],
            'observations'   => ['nullable', 'string', 'max:300'],
            'type'           => ['required', 'string', 'max:1', Rule::in(['B', 'T'])],
            'actualBalance'  => ['required', 'numeric']
        ];

    }
    
    public function destroy() {
        $this->financialIsNumeric($this->financialinstitution);
        return [];
    }
    
    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
    
    private function financialIsNumeric($financialinstitution) {
        if (!is_numeric($financialinstitution)) {
            throw new ContabiliumException('PARAMETER_VALUE_NOT_ALLOWED');
        }
    }
    
}