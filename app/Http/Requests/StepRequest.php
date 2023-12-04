<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class StepRequest extends FormRequest
{
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
        if(!is_int($this->step)) throw new ContabiliumException("STEP_INT");
        if($this->method() == 'POST' && $this->step == 3) throw new ContabiliumException("STEP_RANGE");
    }

    public function rules()
    {
        return match($this->step) {
            1 => $this->step1(),
            2 => $this->step2(),
            3 => $this->step3(),
            4 => $this->step4(),
            5 => $this->step5(),
            default => throw new ContabiliumException("STEP_RANGE")
        };
    }
    
    public function step1()
    {
       return [
           'step' => 'required|integer',
           'name' => 'required|string|max:500',
           'code' => 'required|string|max:50',
           'headingId' => 'required|integer',
           'subHeadingId' => 'nullable|integer',
           'currencyId' => 'required|integer',
           'status' => ['required', Rule::in(['A', 'I'])],
           'description' => 'nullable|string|max:500',
           'iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3']
       ]; 
    }
    
    public function step2()
    {
       return [
           'step' => 'required|integer',
           'code' => 'required|string|max:50',
           'attribute' => 'required',
           'attribute.*.id' => 'required|integer',
           'attribute.*.item' => 'required|integer|distinct'
       ]; 
    }
    
    public function step3()
    {
       return [
           'step' => 'required|integer',
           'tipe' => ['required', Rule::in(['P', 'S'])],
           'unitPriceForAll' =>  'required|boolean',
           'ivaForAll' =>  'required|boolean',
           'variant' => 'required',
           'variant.*.id' => 'required',
           'variant.*.name' => 'required|string|max:500',
           'variant.*.status' => ['required', Rule::in(['A', 'I'])],
           'variant.*.code' => 'required|string|max:50',
           'variant.*.barcode' => 'nullable|string|max:128',
           'variant.*.oemCode' => 'nullable|string|max:50',
           'variant.*.internalCost' => 'nullable|numeric|min:0|decimal:0,3',
           'variant.*.profitability' => 'nullable|numeric|min:0|decimal:0,3',
           'variant.*.unitPrice' => 'required|numeric|min:0|decimal:0,3',
           'variant.*.iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
           'variant.*.minStock' => 'nullable|integer|min:0|max_digits:10',
           'variant.*.stock' => Rule::when($this->tipe == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required', 'nullable'),
           'variant.*.stock.*.stock' => Rule::when($this->tipe == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|numeric|min:0|decimal:0,4', 'nullable'),
           'variant.*.stock.*.inventary' => Rule::when($this->tipe == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|integer', 'nullable')
       ];
    }
    
    public function step4()
    {
       return [
           'step' => 'required|integer',
           'personId' => 'nullable|integer',
           'purchasePlanId' => 'nullable|integer',
           'salePlanId' => 'nullable|integer',
           'merchandisePlanId' => 'nullable|integer',
           'visible' => 'required|boolean',
           'RG5329' => Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'),
           'observations' => 'nullable|string'
       ];
    }
    
    public function step5()
    {
        return [
            'step' => 'required|integer',
            'tipe' => ['required', Rule::in(['P', 'S'])],
            'variant' => 'required',
            'variant.*.id' => Rule::when($this->method() == 'PUT', 'required', 'nullable'),
            'variant.*.name' => 'required|string|max:500',
            'variant.*.status' => ['required', Rule::in(['A', 'I'])],
            'variant.*.code' => 'required|string|max:50',
            'variant.*.barcode' => 'nullable|string|max:128',
            'variant.*.oemCode' => 'nullable|string|max:50',
            'variant.*.internalCost' => 'nullable|numeric|min:0|decimal:0,3',
            'variant.*.profitability' => 'nullable|numeric|min:0|decimal:0,3',
            'variant.*.unitPrice' => 'required|numeric|min:0|decimal:0,3',
            'variant.*.iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'variant.*.minStock' => 'nullable|integer|min:0|max_digits:10',
            'variant.*.stock' => Rule::when($this->tipe == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required', 'nullable'),
            'variant.*.stock.*.stock' => Rule::when($this->tipe == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|numeric|min:0|decimal:0,4', 'nullable'),
            'variant.*.stock.*.inventary' => Rule::when($this->tipe == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|integer|distinct', 'nullable')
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
            }
        }

        //Map de productos hijos
        if ($this->step == 5) {
            foreach($newMap['Variante'] as $key => $value){
                foreach($value as $keyVariante => $valueVariante){
                    $newMap['Variante'][$key][$this->map()[$keyVariante]] = $valueVariante;
                    if($keyVariante != 'stock') unset($newMap['Variante'][$key][$keyVariante]);
                }
            }
        }

        $this->request->replace([]);;
        $this->json->replace([]);

        $this->request->replace($newMap);
        $this->json->replace($newMap);

    }

    private function map(){
        return config('concepts.variant.map');
    }

    private function ivaByCountry()
    {
        return match(JWTAuth::country()) {
            'ar' => config('iva.ar'),
            'cl' => config('iva.cl'),
            'uy' => config('iva.uy')
        };
    }
}