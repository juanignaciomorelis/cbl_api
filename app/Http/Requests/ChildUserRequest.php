<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\LimitationsMongoRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Repositories\Mssql\UsuarioAddinRepository;
use App\Enums\AddinsEnum;

class ChildUserRequest extends FormRequest
{
    public function authorize()
    {
        if (!JWTAuth::parentId() && JWTAuth::type() === 'A' 
            && (JWTAuth::hasPlan("Enterprise")
            || JWTAuth::hasPlan("Full")
            || JWTAuth::hasPlan("Pro")))
            return true;
    }

    public function prepareForValidation()
    {
        //Limitaciones
        $limitation = new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country());
        $addin = new UsuarioAddinRepository(JWTAuth::id(), JWTAuth::country());
        
        if (!$limitation->getLimitationUsages('cuits') &&
            !$addin->hasAddin(JWTAuth::user(), AddinsEnum::CustomsImport, JWTAuth::planEndDate())){
            throw new ContabiliumException('LIMITATIONS_CUIT_MAX_USAGE');
        }
    }

    public function rules()
    {
        return [
            'bussinesName' => 'required|string|max:128',
            'cuit' => 'required|string|max:13',
            'taxCategory' => 'required|string',
            'personality' => 'required|string|max:1',
            'email' => 'required|email',
            'password' => 'required|string|max:20',
            'state' => 'required|int',
            'city' => 'required|int',
            'address' => 'required|string|max:100',
            'floor' => 'nullable|string|max:10'
        ];
    }

    private function map(){      
        return [
            'bussinesName' => 'RazonSocial',
            'cuit' => 'CUIT',
            'taxCategory' => 'CondicionIva',
            'personality' => 'Personeria',
            'email' => 'Email',
            'password' => 'Pwd',
            'state' => 'IDProvincia',
            'city' => 'IDCiudad',
            'address' => 'Domicilio',
            'floor' => 'PisoDepto'
        ];      
    }

    public function passedValidation()
    {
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
}