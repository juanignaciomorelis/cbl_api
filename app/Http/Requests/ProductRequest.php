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
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }


    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
    }

    public function rules()
    {
        return match($this->method()) {
            'POST' => $this->store(),
            'PUT'  => $this->update()
        };
    }
    
    public function store() {
        return [
            'stock' => Rule::when(JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK"), 'required', 'nullable'),
            'stock.*.stock' =>  Rule::when(JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK") , 'required|numeric|min:0|decimal:0,4', 'nullable'),
            'stock.*.inventary' =>  Rule::when(JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK"), 'required|integer|distinct', 'nullable'),
            'code' => 'required|string|max:50',
            'headingId' => 'required|integer',
            'name' => 'required|string|max:500',
            'status' => ['required', Rule::in(['A', 'I'])],
            'currencyId' => 'required|integer',
            'unitPrice' => 'required|numeric|min:0|decimal:0,3',
            'iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'description' => 'nullable|string|max:500',
            'observations' => 'nullable|string',
            'internalCost' => 'nullable|numeric|min:0|decimal:0,3',
            'minStock' => 'nullable|integer|min:0|max_digits:10',
            'oemCode' => 'nullable|string|max:50',
            'personId' => 'nullable|integer',
            'profitability' => 'nullable|numeric|min:0|decimal:0,3',
            'barcode' => 'nullable|string|max:128',
            'subHeadingId' => 'nullable|integer',
            'purchasePlanId' => 'nullable|integer',
            'salePlanId' => 'nullable|integer',
            'merchandisePlanId' => 'nullable|integer',
            'visible' => 'required|boolean',
            'RG5329' => Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'),
            'image' => 'nullable|url|max:150',
            //¿Que debería pasar si no es Arg?
            'providerCode' => 'nullable|string|max:50',
            'ivaRateId' => 'nullable|integer'
        ];
    }
    
    public function update() {
        return [
            'code' => 'required|string|max:50',
            'headingId' => 'required|integer',
            'name' => 'required|string|max:500',
            'status' => ['required', Rule::in(['A', 'I'])],
            'currencyId' => 'required|integer',
            'unitPrice' => 'required|numeric|min:0|decimal:0,3',
            'iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'description' => 'nullable|string|max:500',
            'observations' => 'nullable|string',
            'internalCost' => 'nullable|numeric|min:0|decimal:0,3',
            'minStock' => 'nullable|integer|min:0|max_digits:10',
            'oemCode' => 'nullable|string|max:50',
            'personId' => 'nullable|integer',
            'profitability' => 'nullable|numeric|min:0|decimal:0,3',
            'barcode' => 'nullable|string|max:128',
            'subHeadingId' => 'nullable|integer',
            'purchasePlanId' => 'nullable|integer',
            'salePlanId' => 'nullable|integer',
            'merchandisePlanId' => 'nullable|integer',
            'visible' => 'required|boolean',
            'RG5329' => Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'),
            'image' => 'nullable|url|max:150',
            //¿Que debería pasar si no es Arg?
            'providerCode' => 'nullable|string|max:50',
            'ivaRateId' => 'nullable|integer'
        ];
    }
 
    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

    public function passedValidation(){
        if (isset($this->image)) $this->urlValidate();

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
            "stock" => "stock",
            "image" => "Foto",
            'providerCode' => 'CodigoProveedor',
            'ivaRateId' => 'IDTasaIva'
        ];
    }

    private function ivaByCountry(){
        if(JWTAuth::country() == "ar") return config('iva.ar');
        if(JWTAuth::country() == "cl") return config('iva.cl');
        if(JWTAuth::country() == "uy") return config('iva.uy');
        if(JWTAuth::country() == "py") return config('iva.py');
    }


    private function urlValidate(){
        $urlProtocol = substr(htmlspecialchars($this->image), 0, 5);
        $urlType = substr(htmlspecialchars($this->image), -4);

        if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($this->image), -5);
        
        if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) throw new ContabiliumException('IMAGE_URL_ERROR');      
    }
}