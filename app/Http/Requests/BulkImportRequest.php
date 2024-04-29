<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Imports\CsvImport;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\BulkImportTrait;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Foundation\Http\FormRequest;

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
            '*.Cod SKU agrupador'=> 'required|string|max:50',
            '*.SKU variante'=> 'required|string|max:50',
            '*.Tipo'=> ['required', Rule::in([config('concepts.variant.step.productType'), config('concepts.variant.step.serviceType'), 'P', 'S'])],
            '*.Moneda'=> 'required|string',
            '*.Rubro'=> 'required|string',
            '*.Subrubro'=> 'nullable|string',
            '*.descripcion'=> 'nullable|string|max:500',
            '*.proveedor origen'=> 'nullable|string',
            '*.cuentas compra'=> 'nullable|string',
            '*.cuentas venta'=> 'nullable|string',
            '*.cuenta mercaderia'=> 'nullable|string',
            '*.alcanzado rg'=> Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'),
            '*.observaciones'=> 'nullable|string',
            '*.Nombre de variante'=> 'string|max:500',//'required|string|max:500',
            '*.Atributo 1'=> 'required|string|max:50',
            '*.Variante de atributo 1'=> 'required|string|max:50',
            '*.Atributo 2'=> 'required|string|max:50',
            '*.Variante de atributo 2'=> 'required|string|max:50',
            '*.precio unitario'=> 'required|numeric|min:0|decimal:0,3',
            '*.tipo de iva'=> [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            '*.costo interno'=> 'numeric|min:0|decimal:0,3',
            '*.rentabilidad'=> 'numeric|min:0|decimal:0,3',
            '*.codigo de barra'=> 'nullable|string|max:128',
            '*.stock minimo'=> 'nullable|integer|min:0|max_digits:10',
            '*.cod oem'=> 'nullable|string|max:50',
            '*.Observaciones de variante' => 'nullable|string',
        ];
    }


    public function passedValidation()
    {
        $this->notPermitRG();

        /*
        $newMap = $this->makeVariant($this->json);

        $this->request->replace([]);
        $this->json->replace([]);
        
        $this->request->replace($newMap);
        $this->json->replace($newMap);
        */     
    }


    private function ivaByCountry()
    {
        return match(JWTAuth::country()) {
            'ar' => config('iva.ar'),
            'cl' => config('iva.cl'),
            'uy' => config('iva.uy')
        };
    }


    private function notPermitRG(){
        if(JWTAuth::country() != 'ar' && !is_null($this->input('RG5329'))) throw new ContabiliumException('CONCEPT_RG_COUNTRY_DISABLED');
    }
}
