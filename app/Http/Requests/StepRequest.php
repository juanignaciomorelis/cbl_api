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
        if ($this->input('step') == 2) $this->attributeLimitation();
        if($this->input('step') == 3) $this->skuSanatize();
        
        if($this->input('step') == 1 || $this->input('step') == 2){
            if(isset($this->code))
                $this->merge([
                    'code' => mb_strtoupper($this->code,'UTF-8'),
                ]);
        }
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
           'id' => 'nullable|integer',
           'step' => 'required|integer',
           'name' => 'required|string|max:500',
           'code' => 'required|string|max:50',
           'headingId' => 'required|integer',
           'subHeadingId' => 'nullable|integer',
           'currencyId' => 'required|integer',
           'status' => ['required', Rule::in(['A', 'I'])],
           'description' => 'nullable|string|max:500',
           'iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
           'ivaRateId' => 'nullable|integer'
       ]; 
    }
    
    public function step2()
    {
       return [
           'id' => 'nullable|integer',
           'step' => 'required|integer',
           'type' => ['required', Rule::in(['P', 'S'])],
           'code' => 'required|string|max:50',
           'iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
           'ivaRateId' => 'nullable|integer',
           'status' => ['required', Rule::in(['A', 'I'])],
           'attribute' => 'required',
           'attribute.*.id' => 'required|integer',
           'attribute.*.item' => 'required|integer|distinct',
           'attribute.*.inUse' => 'nullable|boolean'
       ]; 
    }
    
    public function step3()
    {
       return [
           'step' => 'required|integer',
           'unitPriceForAll' =>  'required|boolean',
           'ivaForAll' =>  'required|boolean',
           'variant' => 'nullable',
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
           'variant.*.ivaRateId' => 'nullable|integer',
           'variant.*.providerCode' => 'nullable|string|max:50',
           'variant.*.minStock' => 'nullable|integer|min:0|max_digits:10',
           'variant.*.stock' => 'nullable',
           'variant.*.stock.*.stock' => Rule::when($this->type == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|numeric|min:0|decimal:0,4', 'nullable'),
           'variant.*.stock.*.inventary' => Rule::when($this->type == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|integer', 'nullable')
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
            'uy' => config('iva.uy'),
            'py' => config('iva.py')
        };
    }

    private function attributeLimitation(){
        $attributes = [];
        
        foreach ($this->input('attribute') as $attribute){
            $attributes[$attribute['id']][] = $attribute['item'];

            if (count($attributes) > config('concepts.variant.attribute_max')) throw new ContabiliumException('ATTRIBUTE_MAX');

            if (count($attributes[$attribute['id']]) > config('concepts.variant.attribute_item_max')) throw new ContabiliumException('ATTRIBUTE_ITEM_MAX');
        }
    }

    private function skuSanatize(){
        $variants = $this->input('variant', []);
        $skus   = [];

        foreach ($variants as $key => $variant) {
            if (isset($variant['code'])) {
                $variants[$key]['code'] = mb_strtoupper($variant['code'], 'UTF-8');

                if (in_array($variants[$key]['code'], $skus)) throw new ContabiliumException('SKU_DUPLICATED');
                $skus[] = $variants[$key]['code'];
            }
        }
        $this->merge(['variant' => $variants]);      
    }
}