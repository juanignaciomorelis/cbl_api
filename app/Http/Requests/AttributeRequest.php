<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

use App\Exceptions\ContabiliumValidatorException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;

class AttributeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(!(JWTAuth::hasRole('CUSTOMERS_SALES') || JWTAuth::hasPermission([38,39])) || JWTAuth::hasPlan("Basic")) 
            throw new ContabiliumException('UNAUTHORIZED');
        
        return true;
    }

    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");

        $this->merge([
            'name' => mb_strtoupper($this->name,'UTF-8'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $rules = [
            'name' => ['required','max:50'], //,'alpha_spaces'
            'description' =>['nullable', 'max:2400'],//,'alpha_spaces'
            'items' =>['required', 'array','max:10'],
            'items.*.name' => ['required','max:50','distinct'],//,'alpha_spaces'
            'items.*.description' =>['nullable', 'max:2400'],//,'alpha_spaces'
            'active' =>['required','bool'],
        ];

        if ($this->method() === 'PUT') {
            $rules['items.*.id'] = ['nullable','integer','min:1','max:2147483647'];
        }

        return $rules;
    }


    public function passedValidation(){
        
        $newMap = [];
        foreach($this->map() as $key => $value){
            if($this?->{$key} !== null){
                $newMap[$value] = $this->{$key};
            }else{
                $newMap[$value] = null;
            };
            if($key == 'items'){
                $newItems = [];
                foreach ($this?->{$key} as $items => $item) {
                    $newItems[$items] = array_merge($this->{$key}[$items],['name' => mb_strtoupper($item['name'],'UTF-8')]);
                }
                $newMap[$value] = $newItems;
            }
        }
        $this->request->replace([]);;
        $this->json->replace([]);
        
        $this->request->replace($newMap);
        $this->json->replace($newMap);   
    }

    public function map(){
        return [
            'name' => 'Nombre',
            'description' => 'Descripcion',
            'items' => 'items',
            'active' => 'Activo',
        ];        
    }


    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}
