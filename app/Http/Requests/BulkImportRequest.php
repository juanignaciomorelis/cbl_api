<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Imports\CsvImport;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\BulkImportTrait;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Requests\VariantRequest;

class BulkImportRequest extends VariantRequest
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

        if(count($csv[0]) != config('bulkimport.variant.colums')) throw new ContabiliumException('ENTITY_IN_ERROR');

        $concepts = $this->makeVariant($csv);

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
            'type' => ['required', Rule::in([config('concepts.variant.step.productType'), config('concepts.variant.step.serviceType')])],
            'name' => 'required|string|max:500',
            'code' => 'required|string|max:50',
            'headingId' => 'required|string',
            'subHeadingId' => 'nullable|string',
            'currencyId' => 'required|string',
            'status' => ['required', Rule::in(['A', 'I'])],
            'description' => 'nullable|string|max:500',
            'iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'variant' => 'required',
            'variant.*.name' => 'required|string|max:500',
            'variant.*.description' => 'nullable|string|max:500',
            'variant.*.observations' => 'nullable|string',
            'variant.*.status' => ['required', Rule::in(['A', 'I'])],
            'variant.*.visible' => "boolean",
            'variant.*.code' => 'required|string|max:50',
            'variant.*.barcode' => 'nullable|string|max:128',
            'variant.*.oemCode' => 'nullable|string|max:50',
            'variant.*.internalCost' => 'nullable|numeric|min:0|decimal:0,3',
            'variant.*.profitability' => 'nullable|numeric|min:0|decimal:0,3',
            'variant.*.unitPrice' => 'required|numeric|min:0|decimal:0,3',
            'variant.*.iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'variant.*.minStock' => 'nullable|integer|min:0|max_digits:10',
            'variant.*.childrenAttributes' => 'required',
            'variant.*.childrenAttributes.*.id' => 'required|string',
            'variant.*.childrenAttributes.*.item' =>'required|string',
            'variant.*.edit' => 'nullable|boolean',
            'personId' => 'nullable|integer',
            'purchasePlanId' => 'nullable|integer',
            'salePlanId' => 'nullable|integer',
            'merchandisePlanId' => 'nullable|integer',
            'RG5329' => Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'),
            'observations' => 'nullable|string'
        ];
    }

    public function passedValidation()
    {
        $this->attributeLimitation();
        $this->childItemUnique();
        $this->countVariantsValidate();
        $this->notPermitRG();
        
        if ($this->type == 'P') $this->inventaryUnique();

        /*
        $newMap = [];
        foreach($this->map() as $key => $value){
            if($this?->{$key} !== null){
                $newMap[$value] = $this->{$key};
            }else{
                $newMap[$value] = null;
            }
        }
        //Map de productos hijos
        foreach($newMap['Variante'] as $key => $value){
            foreach($value as $keyVariante => $valueVariante){
                $newMap['Variante'][$key][$this->map()[$keyVariante]] = $valueVariante;
                if($keyVariante != 'stock') unset($newMap['Variante'][$key][$keyVariante]);                
            }
        }
        
        $this->request->replace([]);;
        $this->json->replace([]);
        
        $this->request->replace($newMap);
        $this->json->replace($newMap);
        */
    }
}
