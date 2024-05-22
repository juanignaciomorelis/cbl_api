<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use App\Imports\CsvImport;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\BulkImportTrait;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class BulkImportRequest extends FormRequest
{
    use BulkImportTrait;
    private $start;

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
        $this->start = microtime(true);
        if(!$this->file) throw new ContabiliumException('ENTITY_NOT_FOUND');
        $concept = $this->csv($this->file);

        $this->request->replace([]);
        $this->json->replace([]);
        
        $this->request->replace($concept);
        $this->json->replace($concept);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            //
        ];
    }


    public function passedValidation()
    {
        var_dump('FormRequest : '.(microtime(true) - $this->start));     
    }


    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}
