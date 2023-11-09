<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use App\Providers\Addons\Facades\JWTAuth;

class VariantRequest extends FormRequest
{
    public function authorize()
    {
        return (JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) ? true:false;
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
    
    public function store()
    {
        return [
            'stock' => Rule::when($this->tipe == 'P', Rule::when(JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK"), 'required', 'nullable'), 'nullable'),
            'stock.*.stock' =>  Rule::when($this->tipe == 'P', Rule::when(JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK") , 'required|numeric|min:0|decimal:0,4', 'nullable'), 'nullable'),
            'stock.*.inventary' =>  Rule::when($this->tipe == 'P', Rule::when(JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK"), 'required|integer|distinct', 'nullable'), 'nullable'),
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
            'RG5329' => Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable')
        ];
    }
}
