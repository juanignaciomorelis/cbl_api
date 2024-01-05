<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class BudgetRequest extends FormRequest
{
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([54,55])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
    }

    public function rules()
    {
        return match($this->method()) {
            'POST' => $this->store(),
            'PUT' => $this->update(),
        };
    }

    public function store()
    {
        return [
            "saleConditionId" => 'required|integer',
            "status" => ['required', Rule::in(['A', 'E', 'B', 'R', 'F'])],
            "dateValidity" => 'required|date_format:d/m/Y',
            "createdAt" => 'required|date_format:d/m/Y',
            "currencyId" => 'required|integer',
            "personId" => 'required|integer',
            "sellerId" => 'required|integer',
            "name" => 'required|string|max:255',
            "number" => 'required|integer' ,
            "observations" => 'required|string|max:500',
            "type" => 'required|integer|min:1|max:3',
            "exchangeRate" => 'required|numeric',
            'items' => ['required', 'array', 'max:50'],
            'items.*.total' => ['required', 'integer'],
            'items.*.concept' => ['required', 'max:250'],
            'items.*.unitPrice' => ['required', 'numeric'],
            'items.*.iva' => ['required', 'numeric'],
            'items.*.bonus' => ['required', 'numeric'],
            'items.*.conceptId' => ['required', 'integer'],
        ];
    }

    public function update()
    {
        return [
            //"number" => 'required|integer' ,
            "saleConditionId" => 'required|integer',
            "status" => ['required', Rule::in(['A', 'E', 'B', 'R', 'F'])],
            "dateValidity" => 'required|date_format:d/m/Y',
            "createdAt" => 'required|date_format:d/m/Y',
            "currencyId" => 'required|integer',
            "personId" => 'required|integer',
            "sellerId" => 'required|integer',
            "name" => 'required|string|max:255',
            "observations" => 'required|string|max:500',
            "type" => 'required|integer|min:1|max:3',
            "exchangeRate" => 'required|numeric',
            'items' => ['required', 'array', 'max:50'],
            'items.*.total' => ['required', 'integer'],
            'items.*.concept' => ['required', 'max:250'],
            'items.*.unitPrice' => ['required', 'numeric'],
            'items.*.iva' => ['required', 'numeric'],
            'items.*.bonus' => ['required', 'numeric'],
            'items.*.conceptId' => ['required', 'integer'],
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

    public function passedValidation()
    {
        $newMap = [];
        foreach($this->map() as $key => $value){
            if($this?->{$key} !== null){
                $newMap[$value] = $this->{$key};
            }else{
                $newMap[$value] = null;
            };
            if($key == 'items'){
                $newItems = [];
                foreach ($this?->{$key} as $items => $item) {
                    $newItems[$items] = [
                            "Cantidad" => $item['total'],
                            "Concepto" => mb_strtoupper($item['concept'],'UTF-8'),
                            "PrecioUnitario" => $item['unitPrice'],
                            "Iva" => $item['iva'],
                            "Bonificacion" => $item['bonus'],
                            "IDConcepto" => $item['conceptId']
                        ];
                }
                $newMap[$value] = $newItems;
            }
        }
        $this->request->replace([]);;
        $this->json->replace([]);
        
        $this->request->replace($newMap);
        $this->json->replace($newMap); 
    }

    private function map(){
        return [
            "personId" => "IDPersona",
            "number" => "Numero",
            "name" => "Nombre",
            "description" => "Descripcion",
            "createdAt" => "FechaAlta",
            "dateValidity" => "FechaValidez",
            "wayToPay" => "FormaDePago",
            "status" => "Estado",
            "observations" => "Observaciones",
            "totalNetAmount" => "ImporteTotalNeto",
            "grossTotalAmount" => "ImporteTotalBruto",
            "userRegister" => "UsuarioAlta",
            "userModifies" => "UsuarioModifica",
            "type" => "Tipo",
            "saleConditionId" => "IDCondicionVenta",
            "currencyId" => "IDMoneda",
            "exchangeRate" => "TipoDeCambio",
            "sellerId" => "IdVendedor",
            'items' => 'items'
        ];
    }

}