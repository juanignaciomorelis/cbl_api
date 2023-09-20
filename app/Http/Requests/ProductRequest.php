<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class ProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }


    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'comboItems' =>  'missing',
            'stock' => Rule::when(($this->route()->methods[0] == "POST" || $this->route()->methods[0] == "PUT") && (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required', 'missing'),
            'stock.*.stock' =>  Rule::when(($this->route()->methods[0] == "POST" || $this->route()->methods[0] == "PUT") && (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")) , 'required|decimal:0,4', "missing"),
            'stock.*.inventary' =>  Rule::when(($this->route()->methods[0] == "POST" || $this->route()->methods[0] == "PUT") && (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|integer|distinct', "missing"),
            'variants' => 'missing',
            'code' => 'required|max:50',//|regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/
            'headingId' => 'required|integer',
            'name' => 'required|max:500',//|regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/
            'status' => ['required', Rule::in(['A', 'I'])],
            'currencyId' => 'required|integer',
            'unitPrice' => 'required|decimal:0,3|max_decimals:15,3',
            'iva' => [Rule::in($this->ivaByCountry()), 'required','decimal:0,3'],
            'description' => 'max:500', //regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/|
            'observations' => 'string', //regex:/^[a-zA-Z0-9\s\.\,\-\_\\\ ]+$/
            'internalCost' => 'decimal:0,3|max_decimals:15,3',
            'minStock' => 'integer|max_digits:10',
            'oemCode' => 'nullable|max:50', //|without_spaces|alpha_num
            'personId' => 'integer',
            'profitability' => 'decimal:0,3|max_decimals:15,3',
            'barcode' => 'nullable|max:128', //|without_spaces|alpha_num
            'subHeadingId' => 'integer',
            'purchasePlanId' => 'integer',
            'salePlanId' => 'integer',
            'merchandisePlanId' => 'integer',
            'visible' => 'boolean',
            'showDetailed' => 'boolean',
            'withDispatched' => 'boolean',
            'RG5329' => Rule::when((JWTAuth::country() === 'ar') ,'boolean', 'missing'),
            'autoPrice' => 'missing'
        ];
    }
    public function messages(){
        return [
            "stock.misssing" => "Service concept hasn't stock",
        ];  
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

    public function passedValidation(){
        
        $newMap = [];
        foreach($this->map() as $key => $value){
            if($this?->{$key} !== null){
                $newMap[$value] = $this->{$key};
            }else{
                $newMap[$value] = null;
            };
        }
        $this->request->replace([]);;
        $this->json->replace([]);
        
        $this->request->replace($newMap);
        $this->json->replace($newMap);
        
    }

    private function map(){
        return [
            "name" => "Nombre",
            "code" => "Codigo",
            "description" => "Descripcion",
            "status" => "Estado",
            "currencyId" => "IDMoneda",
            "unitPrice" => "PrecioUnitario",
            "iva" => "Iva",
            "observations" => "Observaciones",
            "internalCost" => "CostoInterno",
            "minStock" => "StockMinimo",
            "oemCode" => "CodigoOEM",
            "personId" => "IDPersona",
            "profitability" => "Rentabilidad",
            "barcode" => "CodigoBarras",
            "headingId" => "IDRubro",
            "subHeadingId" => "IDSubRubro",
            "purchasePlanId" => "IDPlanDeCuentaCompras",
            "salePlanId" => "IDPlanDeCuentaVentas",
            "merchandisePlanId" => "IDPlanDeCuentaMercaderia",
            "visible" => "Visible",
            "showDetailed" => "MostrarDetallado",
            "withDispatched" => "ConDespacho",
            "RG5329" => "AplicaRG5329",
            "stock" => "stock"
        ];
    }

    private function ivaByCountry(){
        if(JWTAuth::country() == "ar") return config('iva.ar');
        if(JWTAuth::country() == "cl") return config('iva.cl');
        if(JWTAuth::country() == "uy") return config('iva.uy');
    }
}
