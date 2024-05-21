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
    protected $variantRequest;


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
        $csv = Excel::toArray(new CsvImport, $this->file);
        $csv = array_pop($csv);
        
        if(!$csv) throw new ContabiliumException('ENTITY_NOT_FOUND');

        $colums = (JWTAuth::country() != 'ar' ? (config('bulkimport.variant.colums')-1) : config('bulkimport.variant.colums'));
        if(count($csv[0]) != $colums) throw new ContabiliumException('BULK_IMPORT_CSV_DISTINC');

        $concept = $this->makeConcept($csv);
        unset($csv);

        if (count($concept) > config('bulkimport.max')) throw new ContabiliumException('BULK_IMPORT_MAX_ERROR');

        $this->request->replace([]);
        $this->json->replace([]);
        
        $this->request->replace($concept);
        $this->json->replace($concept);
        unset($concept);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            '*.Nombre'=> 'required|string|max:500',
            '*.SKU'=> 'required|string|max:50',
            '*.Tipo'=> ['required', Rule::in(['P', 'S'])],
            '*.Estado' => ['required', Rule::in(['A', 'I'])],
            '*.Url Imagen' => ['nullable','url','max:150', function ($attribute, $value, $error) {
                $this->urlValidate($value, $error);
            }],
            '*.Moneda'=> ['required','string', Rule::in(config('bulkimport.currency.'.JWTAuth::country()))],
            '*.Rubro'=> 'required|string',
            '*.Subrubro'=> 'nullable|string',
            '*.descripción'=> 'nullable|string|max:500',
            '*.observaciones'=> 'nullable|string',
            '*.cod oem'=> 'nullable|string|max:50',
            '*.codigo de barra'=> 'nullable|string|max:128',
            '*.proveedor origen'=> 'nullable|string',
            '*.cuentas compra'=> 'nullable|string',
            '*.cuentas venta'=> 'nullable|string',
            '*.cuenta mercaderia'=> 'nullable|string',
            '*.precio unitario'=> 'required|numeric|min:0|decimal:0,3',
            '*.rentabilidad'=> 'numeric|min:0|decimal:0,3',
            '*.costo interno'=> 'numeric|min:0|decimal:0,3',
            '*.stock minimo'=> 'nullable|integer|min:0|max_digits:10',
            '*.RG 5329-2023'=> [Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'),function ($attribute, $value) {
                $this->notPermitRG($value);
            }],
            '*.tipo de iva'=> [Rule::in(config('iva.'.JWTAuth::country())), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            
            /*
            '*.SKU variante'=> 'nullable|string|max:50',
            '*.Nombre de variante'=> 'nullable|max:500|required_with:*.SKU variante',//'required|string|max:500',
            '*.Atributo 1'=> 'nullable|string|max:50|required_with:*.SKU variante',
            '*.Variante de atributo 1'=> 'nullable|string|max:50|required_with:*.Atributo 1',
            '*.Atributo 2'=> 'nullable|string|max:50',
            '*.Variante de atributo 2'=> 'nullable|string|max:50|required_with:*.Atributo 2',
            '*.Observaciones de variante' => 'nullable|string',
            */
        ];
    }


    public function passedValidation()
    {
        //$this->notPermitRG();    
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
}
