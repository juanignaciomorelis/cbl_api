<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class ParameterEntityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */

    public function authorize()
    {
        if(JWTAuth::hasRole(3)) return true;
        throw new ContabiliumException('UNAUTHORIZED');
    }

    public function prepareForValidation(){
        $params = [];
        foreach($this->map()['params'] as $param => $validation){
                if(is_array($validation)) {
                    foreach($validation as $validationItem){
                        $params = $this->castValidation($validationItem, $params, $param);       
                    }
                    continue;
                }
            $params = $this->castValidation($validation, $params, $param);
            
        }

        $this->query->replace([]);
        $this->query->replace($params);
    }

    private function castValidation($validation, $params, $param){
        if($validation == "boolean"){
            $params[$param] = (boolean) $this->{$param};
            return $params;
        }
        
        $params[$param] = $this->{$param};
        return $params;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return  $this->map()['params'];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

    public function passedValidation(){
        
    }

    private function map() : array{
        return require(app_path("Validations/entities.php"));
    }
}
