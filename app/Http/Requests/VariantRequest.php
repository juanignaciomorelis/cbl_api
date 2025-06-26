<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class VariantRequest extends FormRequest
{
    public function authorize()
    {
        if(!(JWTAuth::hasRole('CUSTOMERS_SALES') || JWTAuth::hasPermission([38,39])) || JWTAuth::hasPlan("Basic"))
            throw new ContabiliumException('UNAUTHORIZED');

        return true;
    }

    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");

        if (isset($this->code)) {
            $this->merge([
                'code' => mb_strtoupper($this->code,'UTF-8'),
            ]);
    
            $this->skuSanatize();
        }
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
            'type' => ['required', Rule::in(['P', 'S'])],
            'name' => 'required|string|max:500',
            'code' => 'required|string|max:50',
            'headingId' => 'required|integer',
            'subHeadingId' => 'nullable|integer',
            'currencyId' => 'required|integer',
            'status' => ['required', Rule::in(['A', 'I'])],
            'description' => 'nullable|string|max:500',
            'iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'attribute' => 'required',
            'attribute.*.id' => 'required|integer',
            'attribute.*.item' => 'required|integer|distinct',
            'variant' => 'required',
            'variant.*.id' => 'required|integer|distinct',
            'variant.*.name' => 'required|string|max:500',
            'variant.*.description' => 'nullable|string|max:500',
            'variant.*.observations' => 'nullable|string',
            'variant.*.status' => ['required', Rule::in(['A', 'I'])],
            'variant.*.visible' => "boolean",
            'variant.*.code' => 'required|string|max:50',
            'variant.*.barcode' => 'nullable|string|max:128',
            'variant.*.oemCode' => 'nullable|string|max:50',
            'variant.*.internalCost' => 'nullable|numeric|min:0|decimal:0,3',
            'variant.*.profitability' => 'nullable|numeric|min:0|decimal:0,3',
            'variant.*.unitPrice' => 'required|numeric|min:0|decimal:0,3',
            'variant.*.iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'variant.*.ivaRateId' => 'nullable|integer',
            'variant.*.minStock' => 'nullable|integer|min:0|max_digits:10',
            'variant.*.stock' => Rule::when($this->type == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required', 'nullable'),
            'variant.*.stock.*.stock' => Rule::when($this->type == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|numeric|min:0|decimal:0,4', 'nullable'),
            'variant.*.stock.*.inventary' => Rule::when($this->type == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|integer', 'nullable'),
            'variant.*.childrenAttributes' => 'required',
            'variant.*.childrenAttributes.*.id' => 'required|integer',
            'variant.*.childrenAttributes.*.item' =>'required|integer',
            'variant.*.image' => 'nullable|url:https',
            'variant.*.providerCode' => 'nullable|string|max:50',
            'personId' => 'nullable|integer',
            'purchasePlanId' => 'nullable|integer',
            'salePlanId' => 'nullable|integer',
            'merchandisePlanId' => 'nullable|integer',
            'RG5329' => Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'),
            'observations' => 'nullable|string',
            //¿Que debería pasar si no es Arg?
            'providerCode' => 'nullable|string|max:50',
            'ivaRateId' => 'nullable|integer'
        ];
    }

    public function update()
    {
        return [
            'type' => ['required', Rule::in([config('concepts.variant.step.productType'), config('concepts.variant.step.serviceType')])],
            'name' => 'required|string|max:500',
            'code' => 'required|string|max:50',
            'headingId' => 'required|integer',
            'subHeadingId' => 'nullable|integer',
            'currencyId' => 'required|integer',
            'status' => ['required', Rule::in(['A', 'I'])],
            'description' => 'nullable|string|max:500',
            'iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'attribute' => 'required',
            'attribute.*.id' => 'required|integer',
            'attribute.*.item' => 'required|integer|distinct',
            'variant' => 'required',
            'variant.*.id' => 'required|integer|distinct',
            'variant.*.name' => 'required|string|max:500',
            'variant.*.description' => 'nullable|string|max:500',
            'variant.*.observations' => 'nullable|string',
            'variant.*.status' => ['required', Rule::in(['A', 'I'])],
            'variant.*.visible' => "boolean",
            'variant.*.code' => 'required|string|max:50',
            'variant.*.barcode' => 'nullable|string|max:128',
            'variant.*.oemCode' => 'nullable|string|max:50',
            'variant.*.internalCost' => 'nullable|numeric|min:0|decimal:0,3',
            'variant.*.profitability' => 'nullable|numeric|min:0|decimal:0,3',
            'variant.*.unitPrice' => 'required|numeric|min:0|decimal:0,3',
            'variant.*.iva' => [Rule::in($this->ivaByCountry()), 'required', 'numeric', 'min:0', 'decimal:0,3'],
            'variant.*.ivaRateId' => 'nullable|integer',
            'variant.*.minStock' => 'nullable|integer|min:0|max_digits:10',
            'variant.*.stock' => Rule::when($this->type == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required', 'nullable'),
            'variant.*.stock.*.stock' => Rule::when($this->type == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|numeric|min:0|decimal:0,4', 'nullable'),
            'variant.*.stock.*.inventary' => Rule::when($this->type == 'P'&& (JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")), 'required|integer', 'nullable'),
            'variant.*.childrenAttributes' => 'required',
            'variant.*.childrenAttributes.*.id' => 'required|integer',
            'variant.*.childrenAttributes.*.item' =>'required|integer',
            'variant.*.edit' => 'nullable|boolean',
            'variant.*.image' => 'nullable|url:https|max:150',
            'variant.*.providerCode' => 'nullable|string|max:50',
            'personId' => 'nullable|integer',
            'purchasePlanId' => 'nullable|integer',
            'salePlanId' => 'nullable|integer',
            'merchandisePlanId' => 'nullable|integer',
            'RG5329' => Rule::when((JWTAuth::country() === 'ar') ,'required|boolean', 'nullable'),
            'observations' => 'nullable|string',
            //¿Que debería pasar si no es Arg?
            'providerCode' => 'nullable|string|max:50',
            'ivaRateId' => 'nullable|integer'
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

    public function passedValidation()
    {
        $this->attributeLimitation();
        $this->childItemUnique();
        $this->countVariantsValidate();
        $this->notPermitRG();
        //$this->urlValidate();
        
        if ($this->type == 'P') $this->inventaryUnique();
        
        $newMap = [];
        foreach($this->map() as $key => $value){
            if($this?->{$key} !== null){
                $newMap[$value] = $this->{$key};
            }else{
                $newMap[$value] = null;
            }
        }
        //Map de productos hijos
        foreach($newMap['Variante'] as $key => $value){
            foreach($value as $keyVariante => $valueVariante){
                $newMap['Variante'][$key][$this->map()[$keyVariante]] = $valueVariante;
                if($keyVariante != 'stock') unset($newMap['Variante'][$key][$keyVariante]);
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

    private function inventaryUnique(){
        for ($i=0; $i < count($this->input('variant')); $i++){
            $ids = [];

            foreach ($this->input('variant.'.$i.'.stock.*.inventary') as $id){

                if(in_array($id, $ids)) throw new ContabiliumException('CONCEPT_DISTINCT_ERROR');

                $ids[]= $id;
            }
        }
    }

    private function childItemUnique(){
        for ($i=0; $i < count($this->input('variant')); $i++){
            $ids = [];

            foreach ($this->input("variant.$i.childrenAttributes.*.item") as $id){

                if(in_array($id, $ids)) throw new ContabiliumException('ATTRIBUTE_ITEM_DISTINCT');

                $ids[]= $id;
            }
        }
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
        $skus[] = $this->code;

        foreach ($variants as $key => $variant) {
            if (isset($variant['code'])) {
                $variants[$key]['code'] = mb_strtoupper($variant['code'], 'UTF-8');

                if (in_array($variants[$key]['code'], $skus)) throw new ContabiliumException('SKU_DUPLICATED');
                $skus[] = $variants[$key]['code'];
            }
        }

        $this->merge(['variant' => $variants]);
    }
    
    private function countVariantsValidate(){
        $attributes = [];
        foreach($this->input('attribute') as $value) {
            $attributes[$value['id']][] = $value['item'];
        }

        //comprueba que la cantidad del resultado de la nomenclatura de los atributos sea igual a la cantidad de las variantes puestas en el body
        $attributeCount = match(count($attributes)) {
            1 => count($attributes[array_keys($attributes)[0]]),
            2 => count($attributes[array_keys($attributes)[0]]) * count($attributes[array_keys($attributes)[1]]),
            3 => count($attributes[array_keys($attributes)[0]]) * count($attributes[array_keys($attributes)[1]]) * count($attributes[array_keys($attributes)[2]])
        };
        
        /* COMENTARIO
            A tener en cuenta lo siguiente : Cada variante esta formada por la convinación de los items de los Atributos.
            En base a eso, se estima que la cantidad de variantes es exactamente (if(!=)) el resultado de la multiplicacion de los ItemsAtributos (Ver la logica de arriba)
            Sin embargo, por la nueva logica de  limitaciones el resultado puede ser menor. Por lo cual se agrega una nueva validacion mas especifica en caso de ser un usuario con limitaciones,
            Se espera que el resultado sea menor y se valida que esten presentes todos los items esperados ('attribute.*.item') en los items de las variantes formadas ('variant.*.childrenAttributes.*.item')
        */
        if($attributeCount != ($variantCount = count($this->input('variant')))){
                if (!JWTAuth::hasLimitations()
                    || $variantCount > $attributeCount
                    || !empty(array_diff(
                        $this->input('attribute.*.item'),
                        $this->input('variant.*.childrenAttributes.*.item')
                    ))
                ) throw new ContabiliumException('ATTRIBUTE_AND_VARIANT_COUNT');
        }
            

        //comprueba que en childrenAttributes no se pongan atributos o items que no esten dentro del parametro attribute
        foreach($this->input('variant') as $variant) {
            foreach($variant['childrenAttributes'] as $childAttribute) {
                if(is_bool(collect($this->input('attribute'))->pluck('id')->search($childAttribute['id'])) || is_bool(collect($this->input('attribute'))->pluck('item')->search($childAttribute['item'])))
                    throw new ContabiliumException('ATTRIBUTE_AND_VARIANT_NOT_MATCH');
            }
        }
    }

    private function notPermitRG(){
        if(JWTAuth::country() != 'ar' && !is_null($this->input('RG5329'))) throw new ContabiliumException('CONCEPT_RG_COUNTRY_DISABLED');
    }

    private function urlValidate(){
        for ($i=0; $i < count($this->input('variant')); $i++){
            $imgeUrl = $this->input('variant.'.$i.'.image');

            if (!isset($imgeUrl)) continue;

            $urlProtocol = substr(htmlspecialchars($imgeUrl), 0, 5);
            $urlType = substr(htmlspecialchars($imgeUrl), -4);

            if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($this->image), -5);
            
            if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) throw new ContabiliumException('IMAGE_URL_ERROR');
        }
    }
}