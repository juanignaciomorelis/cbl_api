<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;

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
            'accountName'    => ['required', 'string'],
            'initialBalance' => ['required', 'numeric'],
            'executive'      => ['nullable'],
            'address'        => ['nullable'],
            'phone'          => ['nullable'],
            'email'          => ['nullable'],
            'observations'   => ['nullable', 'max:300'],
            'type'           => ['nullable'],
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
            'accountName'    => ['required'],
            'initialBalance' => ['required', 'numeric'],
            'executive'      => ['nullable'],
            'address'        => ['nullable'],
            'phone'          => ['nullable'],
            'email'          => ['nullable'],
            'observations'   => ['nullable', 'max:300'],
            'type'           => ['nullable'],
            'actualBalance'  => ['required', 'numeric']
        ];

    }
    
    public function destroy() {
        $this->financialIsNumeric($this->financialinstitution);
        return [];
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