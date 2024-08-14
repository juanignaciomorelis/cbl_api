<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class BudgetMailRequest extends FormRequest
{
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([54,55])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'to' => 'required|string|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:500',
            'budgetId' => 'required|integer',
            'entity' => 'required|in:budget',
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

}