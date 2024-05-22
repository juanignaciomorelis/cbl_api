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
        if(!$this->file) throw new ContabiliumException('ENTITY_NOT_FOUND');
        $start = microtime(true);
        $csv = Excel::toArray(new CsvImport, $this->file);
        var_dump(['excel' => microtime(true) - $start, 'hora' => date('H:i:s')]);
        
        $csv = array_pop($csv);
        
        $this->csvConcept($csv);        
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $this->start = microtime(true);
        return [
            '*.Nombre'=> 'required|string|max:500',
            '*.Codigo'=> 'required|string|max:50',
            '*.Tipo'=> ['required', Rule::in(['P', 'S'])],
            '*.Estado' => ['required', Rule::in(['A', 'I'])],
            '*.Foto' => ['nullable','url','max:150', function ($attribute, $value, $error) {
                $this->urlValidate($value, $error);
            }],
            '*.Moneda'=> ['required','string', Rule::in(config('bulkimport.currency.'.JWTAuth::country()))],
            '*.Rubro'=> 'required|string',
            '*.Subrubro'=> 'nullable|string',
            '*.Descripcion'=> 'nullable|string|max:500',
            '*.Observaciones'=> 'nullable|string',
            '*.CodigoOEM'=> 'nullable|string|max:50',
            '*.CodigoBarras'=> 'nullable|string|max:128',
            '*.CodigoProveedor'=> 'nullable|string',
            '*.PlanDeCuentaCompras'=> 'nullable|string',
            '*.PlanDeCuentaVentas'=> 'nullable|string',
            '*.PlanDeCuentaMercaderia'=> 'nullable|string',
            '*.PrecioUnitario'=> 'required|numeric|min:0|decimal:0,3',
            '*.Rentabilidad'=> 'numeric|min:0|decimal:0,3',
            '*.CostoInterno'=> 'numeric|min:0|decimal:0,3',
            '*.StockMinimo'=> 'nullable|integer|min:0|max_digits:10',
            '*.AplicaRG5329'=> [Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'), function ($attribute, $value) {
                $this->notPermitRG($value);
            }],
            '*.Iva'=> [Rule::in(config('iva.'.JWTAuth::country())), 'required', 'numeric', 'min:0', 'decimal:0,3'],
        ];
    }


    public function passedValidation()
    {
        var_dump(['Final' => microtime(true) - $this->start, 'hora' => date('H:i:s')]);       
    }


    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }


    private function notPermitRG($rg){
        if(JWTAuth::country() != 'ar' && !is_null($rg)) throw new ContabiliumException('CONCEPT_RG_COUNTRY_DISABLED');
    }
    

    private function urlValidate($url, $error){
        $urlProtocol = substr(htmlspecialchars($url), 0, 5);
        $urlType = substr(htmlspecialchars($url), -4);

        if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($url), -5);
        
        if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) $error('IMAGE_URL_ERROR');     
    }

    
    private function csvConcept($csv = null){
        $start = microtime(true);
        if(!$csv) throw new ContabiliumException('ENTITY_NOT_FOUND');
        if((count($csv) -1) > config('bulkimport.concept.max')) throw new ContabiliumException('BULK_IMPORT_MAX_ERROR');
        var_dump(['ValidacionCsv-1' => microtime(true) - $start, 'hora' => date('H:i:s')]);

        $start = microtime(true);
        $columns = (JWTAuth::country() != 'ar' ? (config('bulkimport.concept.columns')-1) : config('bulkimport.concept.columns'));
        if(count($csv[0]) != $columns) throw new ContabiliumException('BULK_IMPORT_CSV_DISTINC');
        var_dump(['ValidacionCsv-2' => microtime(true) - $start, 'hora' => date('H:i:s')]);

        $concept = $this->makeConcept($csv);
        unset($csv);

        $start = microtime(true);
        $this->request->replace([]);
        $this->json->replace([]);
        
        $this->request->replace($concept);
        $this->json->replace($concept);
        unset($concept);
        
        var_dump(['Parseo de datos' =>  microtime(true) - $start, 'hora' => date('H:i:s')]);
    }
}
