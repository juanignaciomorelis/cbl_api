<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Imports\CsvImport;
use App\Traits\BulkImportTrait;
use Illuminate\Foundation\Http\FormRequest;
use Maatwebsite\Excel\Facades\Excel;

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
        return false;
    }

    public function prepareForValidation(){
        if(!$this->file) throw new ContabiliumException('ENTITY_NOT_FOUND');
        $csv = Excel::toArray(new CsvImport, $this->file);
        $csv = array_pop($csv);

        if(!$csv) throw new ContabiliumException('ENTITY_NOT_FOUND');

        if(count($csv[0]) != config('bulkimport.variant.colums')) throw new ContabiliumException('ENTITY_IN_ERROR');

        $concepts = $this->makeVariant($csv);

        dd($concepts);

        $this->request->replace([]);;
        $this->json->replace([]);
        
        $this->request->replace($concepts);
        $this->json->replace($concepts); 
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [

        ];
    }
}
