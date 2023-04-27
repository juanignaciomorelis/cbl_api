<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;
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
        if($this->type != 'C' && $this?->comboItems) throw new ContabiliumException("BAD_REQUEST", "Only combo can have comboItems key");
        if($this->type != 'S' && $this?->stock) throw new ContabiliumException("BAD_REQUEST", "Service concept hasn't stock");
        if($this->type != 'A' && $this?->variants) throw new ContabiliumException("BAD_REQUEST", "Only variants can have variants key");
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
            'comboItems' => Rule::when($this->type === "C", 'required'),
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

        ];
    }

    public function failedValidation(Validator $validator){
        $errors = (new ValidationException($validator))->errors();
        throw new ContabiliumException("INVALID_INPUTS", $errors);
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
