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
use Illuminate\Support\Str;

class ChildUserInactivateRequest extends FormRequest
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
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
        if(!$this->userId) throw new ContabiliumException("USER_ID_NOT_EXIST");
        if($this->userId == JWTAuth::id())throw new ContabiliumException('USER_CHILD_USER_AND_PARENTUSER_EQUAL');
    }

    public function rules()
    {
        return [
            'category' => 'required|string|max:255',
            'reason' => 'required|string|max:255'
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

    private function map(){      
        return [
            'category' => 'CategoriaBaja',
            'reason' => 'MotivoBaja'
        ];
    }
}