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

    public function rules(): array
    {
        return [
            "saleConditionId" => 'required|integer|min:1',
            "status" => ['required', Rule::in(['A', 'E', 'B', 'R', 'F'])],
            "dateValidity" => 'required|date_format:d/m/Y',
            "createdAt" => 'required|date_format:d/m/Y',
            "currencyId" => 'required|integer|min:1',
            "personId" => 'required|integer|min:1',
            "sellerId" => 'integer|min:1|nullable',
            "name" => 'string|max:255|nullable',
            "observations" => 'nullable|string|max:500',
            "type" => 'required|integer|min:1|max:3',
            "exchangeRate" => 'required|numeric|min:0',
            'items' => ['required', 'array', 'max:1000'],
            'items.*.total' => ['required', 'numeric','min:0'],
            'items.*.concept' => ['required', 'max:500'],
            'items.*.unitPrice' => ['required', 'numeric'],
            'items.*.finalPrice' => ['nullable', 'numeric', 'min:0'],
            'items.*.iva' => ['required', 'numeric', 'min:0'],
            'items.*.bonus' => ['required', 'numeric', 'min:0'],
            'items.*.conceptId' => ['nullable', 'integer', 'min:1'],
            'items.*.ivaRateId' => ['nullable', 'integer']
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
                            "PrecioFinal" => $item['finalPrice'] ?? null,
                            "Iva" => $item['iva'],
                            "Bonificacion" => $item['bonus'],
                            "IDConcepto" => ($item['conceptId'] ?? null),
                            "IDTasaIva" => $item['ivaRateId'] ?? null,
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