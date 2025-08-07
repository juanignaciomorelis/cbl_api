<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class ElasticMailRequest extends FormRequest
{
    private $entity;
    private $id;

    public function authorize()
    {
        //if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([54,55])) return true;
        //else throw new ContabiliumException('UNAUTHORIZED');
        return true;
    }

    public function prepareForValidation(){
        $this->entity = str_contains($this->path(), 'elasticmail') ? 'required' : 'nullable';
        $this->id = str_contains($this->path(), 'elasticmail') ? 'nullable' : 'required';
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'to' => 'required|string',
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:500',
            'entity' => $this->entity . '|in:budget',
            'id' => $this->id . '|integer',
            'file' => 'nullable|file|mimes:jpg,png,pdf,txt,csv,xlsx',
            'fileName' => 'nullable|string'
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
    
    public function passedValidation(){
        $emails = explode(',', $this->to);
        
        foreach($emails as $email){
            $mail = trim($email);
            if (!filter_var($mail, FILTER_VALIDATE_EMAIL))
                throw new ContabiliumException('MAIL_INVALID');
        }
        
        $this->merge(['countmails' => count($emails)]);
    }
}