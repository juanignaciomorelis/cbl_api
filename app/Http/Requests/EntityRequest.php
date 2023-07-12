<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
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
    
     public function view()
    {
        $this->financialIsNumeric($this->financialinstitution);
        return [
        ];
    }
    
    public function store() {

        return [            
            'baseBankId'     => ['required', 'integer'],
            'currencyId'     => ['required', 'integer'],
            'accountPlanId'  => $this->accountPlanRequired(),
            'enabled'        => ['required', 'boolean'],
            'accountName'    => ['required', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:150'],
            'initialBalance' => ['required', 'numeric'],
            'executive'      => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:200'],
            'address'        => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:300'],
            'phone'          => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:20'],
            'email'          => ['nullable', 'email:rfc,dns', 'max:200'],
            'observations'   => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:300'],
            'type'           => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:1'],
            'actualBalance'  => ['nullable', 'numeric']
        ];
        
    }
    
    public function update() {

        $this->financialIsNumeric($this->financialinstitution);

        return [
            'baseBankId'     => ['required', 'integer'],
            'currencyId'     => ['required', 'integer'],
            'accountPlanId'  => $this->accountPlanRequired(),
            'enabled'        => ['required', 'boolean'],
            'accountName'    => ['required', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:150'],
            'initialBalance' => ['required', 'numeric'],
            'executive'      => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:200'],
            'address'        => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:300'],
            'phone'          => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:20'],
            'email'          => ['nullable', 'email:rfc,dns', 'max:200'],
            'observations'   => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:300'],
            'type'           => ['nullable', 'regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/', 'max:1'],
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
    
    private function accountPlanRequired() {
        return (JWTAuth::accountPlan()) ? 'required|integer':'nullable'; //JWT account_plan = true/false
    }
    
}