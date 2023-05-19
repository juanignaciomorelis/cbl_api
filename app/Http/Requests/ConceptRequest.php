<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;
use App\Exceptions\ContabiliumValidatorException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ConceptRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(!JWTAuth::hasRole(2) || !JWTAuth::hasPermission([38,39])) throw new ContabiliumException('UNAUTHORIZED');
        return true;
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
            'type' => 'required',
            'comboItems' => Rule::when($this->type === "C", 'required', 'missing'),
            'stock' => Rule::when($this->type === "S", 'required', 'missing'),
            'variants' => Rule::when($this->type === "A", 'required', 'missing'),
            'comboItems.*.quantity' => Rule::when($this->type === "C", 'required'),
            'comboItems.*.item' => Rule::when($this->type === "C", 'required'),
            'code' => 'required',
            'headingId' => 'required',
            'name' => 'required',
            'status' => 'required',
            'currencyId' => 'required',
            'autoPrice' => 'required',
            'unitPrice' => 'required',
            'iva' => 'required',
            "RG5329" => "boolean",


        ];
    }
    public function messages(){
        return [
            "comboItems.missing" => 'Only combo can have comboItems key',
            "stock.misssing" => "Service concept hasn't stock",
            "variants.missing" => "Only variants can have variants key",
        
        ];  
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

    public function passedValidation(){

        foreach($this->map() as $key => $value){
            if($this?->{$key} !== null){
                $this->merge([$value => $this->{$key}]);
                $this->json->remove($key);
            }else{
                $this->merge([$value => null]);
            };
        }
        
        $this->request->replace($this->toArray());
    }

    private function map(){
        return [
            "name" => "Nombre",
            "code" => "Codigo",
            "type" => "Tipo",
            "description" => "Descripcion",
            "status" => "Estado",
            "currencyId" => "IDMoneda",
            "unitPrice" => "PrecioUnitario",
            "iva" => "Iva",
            "stock" => "Stock",
            "observations" => "Observaciones",
            "internalCost" => "CostoInterno",
            "minStock" => "StockMinimo",
            "oemCode" => "CodigoOEM",
            "personId" => "IDPersona",
            "profitability" => "Rentabilidad",
            "barcode" => "CodigoBarras",
            "headingId" => "IDRubro",
            "subHeadingID" => "IDSubRubro",
            "purchasePlanId" => "IDPlanDeCuentaCompras",
            "salePlanId" => "IDPlanDeCuentaVentas",
            "merchandisePlanId" => "IDPlanDeCuentaMercaderia",
            "autoPrice" => "PrecioAutomatico",
            "visible" => "Visible",
            "showDetailed" => "MostrarDetallado",
            "withDispatched" => "ConDespacho",
            "RG5329" => "AplicaRG5329",
        ];
    }
}
