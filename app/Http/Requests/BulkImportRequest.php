<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Traits\BulkImportTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Nette\Utils\FileInfo;

class BulkImportRequest extends FormRequest
{
    use BulkImportTrait;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(!(JWTAuth::hasRole('CUSTOMERS_SALES') || JWTAuth::hasPermission([38,39,46])) || JWTAuth::hasPlan("Basic"))
            throw new ContabiliumException('UNAUTHORIZED');

        return true;
    }

    public function prepareForValidation(){
        //Limitaciones
        $limitations = (new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country()))->getSpecificLimitation('bulkImport');
        if (!$limitations['products'] || !$limitations['services']) throw new ContabiliumException('UNAUTHORIZED');
        unset($limitations);

        if (!$this->file) throw new ContabiliumException('BULK_IMPORT_CSV_NOT_EXIST');
        //Se verifica que el archivo pasado sea un texto csv o un texto plano.
        if (!in_array(mime_content_type($this->file->getRealPath()),['text/csv','text/plain'])) throw new ContabiliumException('BULK_IMPORT_INVALID_FILE');
        
        if (filesize($this->file->getRealPath()) > config('bulkimport.maxSize')) throw new ContabiliumException('BULK_IMPORT_TOO_LARGE');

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
        //    
    }


    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}
