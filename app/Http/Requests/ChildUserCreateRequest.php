<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\LimitationsMongoRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use App\Repositories\Mssql\UsuarioAddinRepository;
use App\Enums\AddinsEnum;
use \App\Traits\CuitTrait;

class ChildUserCreateRequest extends FormRequest
{
    use CuitTrait;

    public function authorize()
    {
        if (!JWTAuth::parentId()
            && JWTAuth::type() === 'A'
            && !JWTAuth::isAditional()
            && (JWTAuth::hasPlan("Enterprise")
            || JWTAuth::hasPlan("Full")
            || JWTAuth::hasPlan("FullNew")
            || JWTAuth::hasPlan("Pro")
            || JWTAuth::hasPlan("ProNew")
            || JWTAuth::hasPlan("Contable")
            || JWTAuth::hasPlan("Free")
            || JWTAuth::hasPlan("Standard")
            || JWTAuth::hasPlan("Basic"))) //TODO: Validar plan basic
            return true;
    }

    protected function failedAuthorization()
    {
        throw new ContabiliumException('UNAUTHORIZED');
    }

    public function prepareForValidation()
    {
        //Limitaciones
        $limitation = new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country());
        $addin = new UsuarioAddinRepository(JWTAuth::id(), JWTAuth::country());
        
        if (!$limitation->getLimitationUsages('cuits') &&
            !$addin->hasCountAddin(JWTAuth::user(), AddinsEnum::OneExtraCUIT, JWTAuth::planEndDate())){
            throw new ContabiliumException('LIMITATIONS_CUIT_MAX_USAGE');
        }
    }

    public function rules()
    {
        return [
            'bussinesName' => 'required|string|max:128',
            'cuit' => 'required|integer|digits:11',
            'taxCategory' => [Rule::in(config('user.taxCategory')), 'required', 'string', 'max:2'],
            'personality' => [Rule::in(config('user.personality')), 'required', 'string', 'max:1'],
            'email' => 'required|string|email|max:128',
            'password' => ['required', 'string', 'min:8', 'max:20', 'regex:' . config('user.validation.pwdRegex')],
            'stateId' => 'required|integer',
            'cityId' => 'required|integer',
            'address' => 'required|string|max:100',
            'floor' => 'nullable|string|max:10'
        ];
    }

    public function passedValidation()
    {
        if(!$this->cuitValidation($this->cuit)) throw new ContabiliumException('CUIT_LENGTH_ERROR');
        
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