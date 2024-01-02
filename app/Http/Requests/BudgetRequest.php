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
        };
    }

    public function store()
    {
        return [
            "saleConditionId" => 'required|integer', //condicionesPago
            "status" => ['required',Rule::in(['A','E','B','R','F'])], //estado
            "dateValidity" => 'required|date_format:d/m/Y', //fecha
            "createdAt" => 'required|date_format:d/m/Y', //fechaAlta
            "currencyId" => 'required|integer', //idMoneda
//            "defaultCurrencyId" => 'required|integer', //idMoneda
            "personId" => 'required|integer',
            "sellerId" => 'required|integer',
            "name" => 'required|string|max:255',
            "number" => 'required|string|max:255',
            "observations" => 'required|string|max:500',
            "type" => 'required|integer',
            "exchangeRate" => 'required|numeric',
            'items' => 'required|array',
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
        ];
    }

}