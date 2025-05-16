<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use Illuminate\Auth\Access\AuthorizationException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Usuario;
use Illuminate\Contracts\Validation\Validator;

class CurrencyActivation extends FormRequest
{
    public function authorize()
    {
        //Solo para los planes Enterprise, Full o Pro pueden ejecutar este endpoint.
        if (JWTAuth::country() === config('countries.name_reverse.Argentina')
                && JWTAuth::type() === 'A'
                && (JWTAuth::hasPlan("ProNew")
                || JWTAuth::hasPlan("Full") 
                || JWTAuth::hasPlan("FullNew")
                || JWTAuth::hasPlan("Contable")
                || JWTAuth::hasPlan("Enterprise")
                || JWTAuth::hasPlan("Free")))
            return true;
    }

    protected function failedAuthorization()
    {
        throw new ContabiliumException('UNAUTHORIZED');
    }

    public function prepareForValidation()
    {
        //Solo para usuarios principales
        $user = Usuario::on(JWTAuth::country())->where('IDUsuario', JWTAuth::id())->first();
        
        if (isset($user->IDUsuarioPadre) || $user->IDUsuarioPadre)
            throw new ContabiliumException('BICURRENCY_PARENT_NOT_FOUND');
    }

    public function rules()
    {
        return [
        ];
    }

    public function passedValidation()
    {
        //    
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}