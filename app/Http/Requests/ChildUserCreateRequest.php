<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use App\Traits\ChildUserAuthorizeTrait;
use App\Traits\CuitTrait;
use App\Traits\UserAddinsAndLimitationTrait;
use App\Traits\CheckPlanTrait;
use App\Providers\Addons\Facades\JWTAuth;

class ChildUserCreateRequest extends FormRequest
{
    use ChildUserAuthorizeTrait;
    use CuitTrait;
    use UserAddinsAndLimitationTrait;
    use CheckPlanTrait;
    
    public function authorize()
    {
        return $this->childUserAuth();
    }

    protected function failedAuthorization()
    {
        throw new ContabiliumException('UNAUTHORIZED');
    }

    public function prepareForValidation()
    {
        if ($this->expiredPlan()) throw new ContabiliumException('USER_EXPIRED_PLAN');
        if (!$this->hasAddinOrLimitation()) throw new ContabiliumException('LIMITATIONS_CUIT_MAX_USAGE');
    }

    public function rules()
    {
        $country = JWTAuth::country() ?? $this->input('country');
        
        // Reglas específicas para CUIT/RUT/CI según país
        $cuitRules = '';
        switch ($country) {
            case 'cl':
                $cuitRules = 'required|digits_between:7,10';
                break;
            case 'uy':
            case 'Uruguay':
                $cuitRules = 'required|digits_between:8,12';
                break;
            case 'py':
                $cuitRules = 'required|digits_between:8,9';
                break;
            default:
                $cuitRules = 'required|integer|digits:11';
                break;
        }
        
        // Reglas base comunes
        $rules = [
            'bussinesName' => 'required|string|max:128',
            'cuit' => $cuitRules,
            'taxCategory' => [Rule::in(config('user.taxCategory')), 'required', 'string', 'max:5'],
            'personality' => [Rule::in(config('user.personality')), 'required', 'string', 'max:1'],
            'email' => 'required|string|email|max:128',
            'password' => ['required', 'string', 'min:8', 'max:20', 'regex:' . config('user.validation.pwdRegex')],
            'stateId' => 'required|integer',
            'cityId' => 'required|integer',
            'address' => 'required|string|max:100',
            'floor' => 'nullable|string|max:10'
        ];
        
        return $rules;
    }

    public function passedValidation()
    {
        // Get country from JWT or request
        $country = JWTAuth::country() ?? $this->input('country');
        
        // Validate CUIT/RUT based on country
        if ($country === 'cl') {
            // Chile: Validate RUT
            if (!$this->chileRutValidation($this->cuit)) {
                throw new ContabiliumException('INVALID_CHILE_RUT');
            }
        } elseif ($country === 'uy' || $country === 'Uruguay') {
            // Uruguay: Validate CI
            if (!$this->uruguayCiValidation($this->cuit)) {
                throw new ContabiliumException('INVALID_URUGUAY_CI');
            }
        } elseif ($country === 'py') {
            // Paraguay: Validate RUC
            if (!$this->paraguayRucValidation($this->cuit)) {
                throw new ContabiliumException('CUIT_LENGTH_ERROR');
            }
        } else {
            // Other countries: Validate CUIT
            if (!$this->cuitValidation($this->cuit)) {
                throw new ContabiliumException('CUIT_LENGTH_ERROR');
            }
        }
        
        $newMap = [];

        foreach($this->map() as $key => $value){
            if($this?->{$key} !== null){
                $newMap[$value] = $this->{$key};
            }else{
                $newMap[$value] = null;
            }
        }

        $this->request->replace([]);
        $this->json->replace([]);

        $this->request->replace($newMap);
        $this->json->replace($newMap);
    }

    public function failedValidation(Validator $validator)
    {
        throw new ContabiliumValidatorException($validator);
    }

    private function map(){      
        return [
            'bussinesName' => 'razonSocial',
            'cuit' => 'cuit',
            'taxCategory' => 'condicionIva',
            'personality' => 'personeria',
            'email' => 'email',
            'password' => 'pwd',
            'stateId' => 'idProvincia',
            'cityId' => 'idCiudad',
            'address' => 'domicilio',
            'floor' => 'pisoDepto'
        ];      
    }
}