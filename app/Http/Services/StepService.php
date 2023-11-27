<?php

namespace App\Http\Services;
use App\Http\Services\VariantService;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\ItemsAttributesRepository;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Redis;

class StepService extends Service
{
    private $redis;

    public function __construct(
            public VariantService $variantService,
            public AttributesRepository $attributesRepository,
            public ItemsAttributesRepository $itemsRepository
            ){
        $this->redis = Redis::connection(JWTAuth::country());
            }

    public function validateStep($payload){

        //Validation
        if(in_array($payload->step, [1,3,4])) $this->variantService->conceptsValidations($payload);
        if($payload->step == 2) $this->variantService->attributes($payload->Atributo, null);
        $this->checkErrors($this->variantService->errors);

        //Create schema of child concepts
        if ($payload->step == 2) {

            $attributes = collect($payload->Atributo)->groupBy('id')->toArray();

            $attributes_array = [];

            foreach($attributes as $items) {
                $attributes_array[] = $items;
            }

            $concepts = $this->createChildConcept($payload->Codigo, $attributes_array);
            $redis = $this->saveRedis($concepts);

            if($redis) return [];

        }

        return [];

    }
    
    public function getChildConcepts(){
        
        //TODO: Traer los conceptos hijos guardados
        //transformarlos en una collection y paginarlos

    }
    
    private function createChildConcept($code, $attributes){

        $result = [];

        //El modelo de negocio indica que hay minimo 1 y maximo 3 atributos
        foreach($attributes[0] as $param0) { #Attribute 1
            if (isset($attributes[1])) {
                foreach($attributes[1] as $param1) { #Attribute 2
                    if (isset($attributes[2])) {
                        foreach($attributes[2] as $param2) { #Attribute 3
                            $result[] = $this->sanitizeChildConcept($code, $this->itemsRepository->getById($param0['item'])->Nombre, $this->itemsRepository->getById($param1['item'])->Nombre, $this->itemsRepository->getById($param2['item'])->Nombre);
                        }
                    } else {
                        $result[] = $this->sanitizeChildConcept($code, $this->itemsRepository->getById($param0['item'])->Nombre, $this->itemsRepository->getById($param1)->Nombre);
                    }
                }
            } else {
                $result[] = $this->sanitizeChildConcept($code, $this->itemsRepository->getById($param0['item'])->Nombre);
            }
        }

        return $result;

    }
    
    private function sanitizeChildConcept($concept, $attribute1, $attribute2 = null, $attribute3 = null){

        $attribute2 = ($attribute2) ? ' ' . $attribute2:'';
        $attribute3 = ($attribute3) ? ' ' . $attribute3:'';

        $conceptName = $concept . ' ' . $attribute1 . $attribute2 . $attribute3;

        $conc = (strlen($concept) > 3) ? substr($concept, 0, 4):$concept;
        $attr0 = trim((strlen($attribute1) > 3) ? substr($attribute1, 0, 3):$attribute1);
        $attr1 = trim((strlen($attribute2) > 3) ? substr($attribute2, 0, 3):$attribute2);
        $attr2 = trim((strlen($attribute3) > 3) ? substr($attribute3, 0, 3):$attribute3);

        $conceptCode = strtoupper($conc . '-' . $attr0 . '-' . $attr1 . '-' . $attr2);
        
        $modelSku = \App\Models\Concept::duplicateSku($conceptCode)->first();
        
        //En caso de que al autogenerar el SKU e mismo ya exista se deberá crear el SKU un número autoincrementa ej: REME-ROJ-DIB-L-0001
        if ($modelSku){

            $skuWithNumber = \App\Models\Concept::where('Codigo', 'LIKE', $conceptCode.'%[1-9]')->orderBy('Codigo', 'DESC')->first();

            if ($skuWithNumber) {
                $skuNumber = (int)substr($skuWithNumber->Codigo, -4) + 1;
                $conceptCode = substr($skuWithNumber->Codigo, 0, -4) . $skuNumber;
            } else {
                $conceptCode = $conceptCode . '-0001';
            }

        }

        //['name' => 'Remera S rojo Flores', 'sku' => 'REME-roj-S-Flo']
        return [
            'name' => $conceptName,
            'code' => $conceptCode,
            'unitPrice' => 0,
            'iva' => 0,
            'status' => 0,
            'barcode' => ''
            ];

    }
    
    private function getRedis($key, $step){
        return json_decode($this->redis->hGet($key, $step));
    }
    
    private function saveRedis($concepts) {
        return $this->redis->hSet('concept', JWTAuth::id(), json_encode([$concepts]));   
    }
}