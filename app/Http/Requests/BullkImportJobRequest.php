<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BullkImportJobRequest extends FormRequest
{
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');        
    }
    
    public function prepareForValidation()
    {
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
    }

    public function rules()
    {
        return [
            'concept' => ['required', Rule::in(['U', 'V'])],
        ];
    }
}
