<?php

namespace App\Http\Services;
use App\Models\Concept;
use App\Models\ConceptsAttributes;
use App\Models\ConceptStock;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ItemsAttributesRepository;
use Illuminate\Support\Facades\Redis;

class StepService extends Service
{
    private $redis;
    private $result;

    public function __construct(
            public VariantService $variantService,
            public AttributesRepository $attributesRepository,
            public ItemsAttributesRepository $itemsRepository,
            public ConceptsRepository $conceptsRepository,
            public InventoryService $inventaryService
            ){
        $this->redis = Redis::connection(JWTAuth::country());
        $this->result = [];
            }

    public function validateStep($payload){

        //Validation
        if($payload->step == 1) {
            if(isset($payload->Id) && $payload->Id)
                $this->variantService->conceptsValidations($payload, $payload->Id);
            else
                $this->variantService->conceptsValidations($payload);
        }
        $time_start = microtime(true);
        if($payload->step == 2) $this->variantService->attributes($payload->Atributo, null, null);
        $time_end = microtime(true);
        $validationAttributes = $time_end - $time_start;
        $this->checkErrors($this->variantService->errors);

        //Create schema of child concepts
        if ($payload->step == 2) {
            
            if(isset($payload->Id) && $payload->Id)
                $this->variantService->conceptsValidations($payload, $payload->Id);

            $attributes = collect($payload->Atributo)->groupBy('id')->toArray();

            $attributes_array = [];

            foreach($attributes as $items) {
                $attributes_array[] = $items;
            }
            
            $time_start = microtime(true);
            if(isset($payload->Id) && $payload->Id)
                $concepts = $this->editChildConcept($payload, $attributes_array);
            else
                $concepts = $this->createChildConcept($payload, $attributes_array);
            $time_end = microtime(true);
            $createChildConcept = $time_end - $time_start;

            $time_start = microtime(true);
            $conceptModel = new \App\Models\Concept;
            $repeatedSkus = $conceptModel->whereIn('Codigo', collect($concepts)->pluck('code')->toArray())->pluck('Codigo'); //SKUs repetidos encontrados en la DB
            $time_end = microtime(true);
            $conceptsModelTime = $time_end - $time_start;

            $time_start = microtime(true);
            foreach($concepts as $id => $concept){

                $repeatedSku = false;
                
                if(!isset($concept['edit']))
                    $repeatedSku = $repeatedSkus->search($concept['code']); //busca match del SKU del concepto hijo con los SKU repetidos encontrados

                if ($repeatedSku !== false){ //SKU Repetido en DB
                    $skuWithNumber = $conceptModel->where('Codigo', 'LIKE', $concept['code'] . '-[0-9][0-9][0-9][0-9]')->orderBy('Codigo', 'DESC')->first();

                    if ($skuWithNumber) { //Si en la DB existe el SKU con el numero autoincremental
                        $skuNumber = str_pad((int)mb_substr($skuWithNumber->Codigo, -4) + 1, 4, "0", STR_PAD_LEFT);
                        $concept['code'] = mb_substr($skuWithNumber->Codigo, 0, -4) . $skuNumber;

                        //Si existe dentro de concepts le agrega una letra del alfabeto para que no se pise
                        if(array_search($concept['code'], array_column($concepts, 'code'))){
                            $alphabet = range('A', 'Z');
                            if(preg_match("/-[0-9][0-9][0-9][0-9]-[A-Z]/", $concept['code'])){
                                $word = mb_substr($concept['code'], -1);
                                $wordNumber = array_search($word, $alphabet);
                                $wordNumberAfter = $wordNumber + 1;
                                //true = XXXX-XXX-XXX-XXX-[A-Z] | false = XXXX-XXX-XXX-XXX-[A-Z]+[A-Z]
                                $concept['code'] = mb_substr($concept['code'], 0, -1) . ($alphabet[$wordNumberAfter] ?? $alphabet[$wordNumber] . $alphabet[0]);
                            }
                            if(preg_match("/-[0-9][0-9][0-9][0-9]*/", $concept['code'])) $concept['code'] = $concept['code'] . '-' . $alphabet[0];
                        }
                    } else { //En caso de autogenerar el SKU y el mismo ya exista se deberá crear el SKU con un número autoincremental ej: REME-ROJ-DIB-L-0001
                        $concept['code'] = $concept['code'] . config('concepts.variant.step.codeAutoincrement');
                    }
                    
                    $concepts[$id] = $concept;
                }

            }
            $time_end = microtime(true);
            $createSku = $time_end - $time_start;
            
            $time_start = microtime(true);
            $this->storeRedis($concepts);
            $time_end = microtime(true);
            $storeRedis = $time_end - $time_start;

        }

        return $payload->step != 2 ? []:
            [
                'time' => [
                    'validationAttributes' => $validationAttributes,
                    'createChildConcept' => $createChildConcept,
                    'conceptModel' => $conceptsModelTime,
                    'createSku' => $createSku,
                    'storeRedis' => $storeRedis
                ]
            ];

    }

    public function getChildConcepts($items){

        $concepts = $this->showRedis();

        if ($concepts) {
            return $items ? collect($concepts[0])->paginate($items):$concepts[0];
        } else {
            return [];
        }

    }

    public function updateChildConcepts($unitPriceForAll, $ivaForAll, $variants){

        $concepts = $this->showRedis();

        if(!$concepts) $this->checkErrors(['STEP_REDIS_NOT_VARIANTS']);

        if ($variants) {

            //Busca si existe la primer variante para los parametros all
            if ($ivaForAll || $unitPriceForAll) {
                $firstId = collect($concepts[0])->pluck('id')->search($variants[0]['id']);
                if($firstId != 0) $this->checkErrors(['FOR_ALL_FIRST_CONCEPT_NOT_EXIST']);
            }
            //dd($variants);
            //Busca duplicados dentro del obj de front
            $SKU_duplicated = $this->duplicateSKU($variants);

            if($SKU_duplicated){
                $this->checkErrors(['SKU_DUPLICATED']);
            }

            //Busca duplicados dentro de redis
            /*
             * TODO: Posible solucion es correr esto a lo ultimo una vez se guardan los datos en la DB
             * utilizando la misma logica que en la linea 157
             */
            /*foreach($variants as $variant){
                foreach($concepts[0] as $concept){
                    if($variant['id'] != $concept->id)
                        if($variant['code'] == $concept->code)
                            $this->checkErrors(['SKU_DUPLICATED']);
                }
            }*/

            //Busca duplicados dentro de la DB
            $conceptsError = [];

            foreach($variants as $variant){
                if(isset($variant['edit'])) $skuDuplicate = $this->conceptsRepository->duplicateCode($variant['code'], $variant['id']);
                if(!isset($variant['edit'])) $skuDuplicate = Concept::duplicateSku($variant['code'])->first();

                if ($skuDuplicate) {
                    $conceptsError[] = $variant['code'];
                } else { //Reemplaza la variante editada
                    $id = collect($concepts[0])->pluck('id')->search($variant['id']); //Busca el id correspondiente
                    $concepts[0][$id] = $variant;
                }
            }

            if($conceptsError) $this->checkErrors(['SKU_DUPLICATED']);

            //Busca duplicados dentro de redis
            $SKU_redis_duplicated = $this->duplicateSKU(json_decode(json_encode($concepts[0]), true));

            if($SKU_redis_duplicated){
                $this->checkErrors(['SKU_DUPLICATED']);
            }

            //Toma el iva y el precio unitario de la primer variante y se lo aplica a las demas
            if($ivaForAll || $unitPriceForAll) {
                foreach($concepts[0] as $id => $concept) {
                    $concept = (array)$concept;
                    if($ivaForAll) $concept['iva'] = $variants[0]['iva'];
                    if($unitPriceForAll) $concept['unitPrice'] = $variants[0]['unitPrice'];
                    if(isset($concept['edit'])) $concept['edit'] = true;
                    $concepts[0][$id] = $concept;
                }
            }
            
            return $this->storeRedis($concepts[0]);
  
        }
        
        return [];

    }
    
    private function createChildConcept($payload, $attributes){

        $id = 0;
        //El modelo de negocio indica que hay minimo 1 y maximo 3 atributos
        foreach($attributes[0] as $param0) { #Attribute 1
            if (isset($attributes[1])) {
                foreach($attributes[1] as $param1) { #Attribute 2
                    if (isset($attributes[2])) {
                        foreach($attributes[2] as $param2) { #Attribute 3
                            $this->result[] = $this->sanitizeChildConcept(
                                    $id,
                                    $payload->Codigo,
                                    $payload->Tipo,
                                    $payload->Iva,
                                    $payload->IDTasaIva,
                                    $payload->Estado,
                                    [$param0, $param1, $param2],
                                    $this->itemsRepository->getById($param0['item'])->Nombre,
                                    $this->itemsRepository->getById($param1['item'])->Nombre,
                                    $this->itemsRepository->getById($param2['item'])->Nombre
                                    );
                            $id++;
                        }
                    } else {
                        $this->result[] = $this->sanitizeChildConcept(
                                $id,
                                $payload->Codigo,
                                $payload->Tipo,
                                $payload->Iva,
                                $payload->IDTasaIva,
                                $payload->Estado,
                                [$param0, $param1],
                                $this->itemsRepository->getById($param0['item'])->Nombre,
                                $this->itemsRepository->getById($param1['item'])->Nombre
                                );
                        $id++;
                    }
                }
            } else {
                $this->result[] = $this->sanitizeChildConcept(
                        $id,
                        $payload->Codigo,
                        $payload->Tipo,
                        $payload->Iva,
                        $payload->IDTasaIva,
                        $payload->Estado,
                        [$param0],
                        $this->itemsRepository->getById($param0['item'])->Nombre
                        );
                $id++;
            }
        }

        return $this->result;

    }
    
    private function editChildConcept($payload, $attributes) {

        $newAttributes = [];
        $oldAttributes = [];

        //Separa atributos nuevos y viejos
        foreach($attributes as $id => $attribute) {
            foreach($attribute as $item) {
                if($item['inUse']) {
                    $oldAttributes[$id][] = $item;
                } else {
                    $newAttributes[$id][] = $item;
                }
            }
        }

        if ($newAttributes) { //Generacion de variantes nuevas

            //Generacion de id aleatorio para que no se pise con las variantes a editar
            $id = \Carbon\Carbon::parse(date("Y/m/d H:i:s"))->timestamp + Concept::latest()->first()->IDConcepto;

            //Primer atributo no existe pero se agregan nuevos items en atributos 2 y/o 3
            if (!isset($newAttributes[0])) {
                if(isset($newAttributes[1]) && isset($newAttributes[2])) { //No existe items en el atributo 1 pero si en 2 y 3 
                    $attributes1 = $oldAttributes[0];
                    $attributes2 = $newAttributes[1];
                    $attributes3 = $newAttributes[2];
                    if(isset($oldAttributes[1])) unset($oldAttributes[1]);
                    if(isset($oldAttributes[2])) unset($oldAttributes[2]);
                } else {
                    if(isset($newAttributes[1])) { //No existen items en atributo 1 ni 3
                        $attributes1 = $oldAttributes[0];
                        if(isset($oldAttributes[1])) unset($oldAttributes[1]);
                    } else { //No existen items nuevos en atributo 1 ni 2, pero si en atributo 3
                        $attributes1 = $oldAttributes[0];
                        $attributes2 = $oldAttributes[1];
                        if(isset($oldAttributes[2])) unset($oldAttributes[2]);
                    }
                }
            } else {
                $attributes1 = (isset($newAttributes[0]) || isset($oldAttributes[0])) ? array_merge(isset($newAttributes[0]) ? $newAttributes[0]:[], isset($oldAttributes[0]) ? $oldAttributes[0]:[]):null;
            }

            $attributes2 = (isset($newAttributes[1]) || isset($oldAttributes[1])) ? array_merge(isset($newAttributes[1]) ? $newAttributes[1]:[], isset($oldAttributes[1]) ? $oldAttributes[1]:[]):null;
            $attributes3 = (isset($newAttributes[2]) || isset($oldAttributes[2])) ? array_merge(isset($newAttributes[2]) ? $newAttributes[2]:[], isset($oldAttributes[2]) ? $oldAttributes[2]:[]):null;

            if(isset($attributes2)) {
                foreach($attributes1 as $newAttr1) {
                    foreach($attributes2 as $newAttr2) {
                        if (isset($attributes3)) {
                            foreach($attributes3 as $newAttr3) {
                                if($newAttr1['inUse'] && $newAttr2['inUse'] && $newAttr3['inUse']) continue; //Pasa por alto los repetidos
                                $this->result[] = $this->sanitizeChildConcept(
                                        $id,
                                        $payload->Codigo,
                                        $payload->Tipo,
                                        $payload->Iva,
                                        $payload->IDTasaIva,
                                        $payload->Estado,
                                        [$newAttr1, $newAttr2, $newAttr3],
                                        $this->itemsRepository->getById($newAttr1['item'])->Nombre,
                                        $this->itemsRepository->getById($newAttr2['item'])->Nombre,
                                        $this->itemsRepository->getById($newAttr3['item'])->Nombre
                                        );
                                $id++;
                            }
                        } else {
                            if($newAttr1['inUse'] && $newAttr2['inUse']) continue; //Pasa por alto los repetidos
                            $this->result[] = $this->sanitizeChildConcept(
                                    $id,
                                    $payload->Codigo,
                                    $payload->Tipo,
                                    $payload->Iva,
                                    $payload->IDTasaIva,
                                    $payload->Estado,
                                    [$newAttr1, $newAttr2],
                                    $this->itemsRepository->getById($newAttr1['item'])->Nombre,
                                    $this->itemsRepository->getById($newAttr2['item'])->Nombre
                                    );
                            $id++;
                        }
                    }
                }
            } else {
                foreach($attributes1 as $newAttr1) {
                    if($newAttr1['inUse']) continue; //Pasa por alto los repetidos
                    $this->result[] = $this->sanitizeChildConcept(
                            $id,
                            $payload->Codigo,
                            $payload->Tipo,
                            $payload->Iva,
                            $payload->IDTasaIva,
                            $payload->Estado,
                            [$newAttr1],
                            $this->itemsRepository->getById($newAttr1['item'])->Nombre
                            );
                    $id++;
                }
            }

        }

        //Trae los conceptos(variantes) ya guardadas en la DB con anterioridad
        $concepts = Concept::where('IDConceptoPadre', $payload->Id)->get();

        //Armado del objeto con las variantes editables para el step 3
        $oldChildConcepts = $concepts->map(function ($item) {
            
            //Trae el stock asignado del concepot hijo
            if ($item->Tipo == 'P') {

                $stock = [];

                $conceptStock = ConceptStock::where('IDConcepto', $item->IDConcepto)->get();

                if ($conceptStock) {
                    $stock = $conceptStock->map(function ($item) {
                        return ['stock' => $item->Stock, 'inventary' => $item->IDInventario];
                    })->toArray();
                }

            } else {
               $stock = null; 
            }
            
            //Trae los attributos asignados del concepto hijo
            $attribute = ConceptsAttributes::where('IDConceptoHijo', $item->IDConcepto)->get();
            
            $childerAttributes = $attribute->map(function ($item) {
                return ['id' => (int)$item->IDAtributo, 'item' => (int)$item->IDItemsAtributo];
            });

            return [
                'id' => $item->IDConcepto,
                'name' => $item->Nombre,
                'status' => $item->Estado,
                'code' => $item->Codigo,
                'barcode' => $item->CodigoBarras,
                'oemCode' => $item->CodigoOEM,
                'internalCost' => $item->CostoInterno,
                'profitability' => $item->Rentabilidad,
                'unitPrice' => $item->PrecioUnitario,
                'finalPrice' => $item->PrecioFinal,
                'iva' => $item->Iva,
                'ivaRateId' => $item->IDTasaIva,
                'minStock' => $item->StockMinimo,
                'description' => $item->Descripcion,
                'observations' => $item->Observaciones,
                'edit' => false,
                'providerCode' => $item->CodigoProveedor,
                //'stock' => $stock,
                'childrenAttributes' => $childerAttributes->toArray()
            ];

        });

        return array_merge($this->result, $oldChildConcepts->toArray()); //Retorna un array con las variables nuevas y las viejas

    }
    
    private function sanitizeChildConcept($id, $concept, $type, $iva, $ivaRateId, $status, $attributeInfo, $attribute1, $attribute2 = null, $attribute3 = null){

        $attribute2 = ($attribute2) ? ' ' . $attribute2:'';
        $attribute3 = ($attribute3) ? ' ' . $attribute3:'';

        $conceptName = $concept . ' ' . $attribute1 . $attribute2 . $attribute3;

        //Sacamos espacios vacios al principio y al final del string
        $attribute1 = trim($attribute1);
        $attribute2 = trim($attribute2);
        $attribute3 = trim($attribute3);

        $conc = (strlen($concept) > 30) ? mb_substr($concept, 0, 30):$concept;
        $attr0 = trim((strlen($attribute1) > 3) ? mb_substr($attribute1, 0, 3):$attribute1);
        $attr1 = trim((strlen($attribute2) > 3) ? mb_substr($attribute2, 0, 3):$attribute2);
        $attr2 = trim((strlen($attribute3) > 3) ? mb_substr($attribute3, 0, 3):$attribute3);

        $conceptCode = strtoupper($conc . '-' . $attr0 . ($attr1 ? '-' . $attr1:'') . ($attr2 ? '-' . $attr2:''));

        //Se agrega un int autoincremental si se encuentran sku repetidos
        foreach($this->result as $childConcept){
            if($childConcept['code'] === $conceptCode) {
                if(preg_match("/-[0-9]/", $conceptCode)){
                    $skuSplit = explode('-', $conceptCode);
                    $skuKeylast = array_key_last($skuSplit);
                    $skuNumber = (int)$skuSplit[$skuKeylast] + 1;
                    $skuNumberCount = strlen($skuSplit[$skuKeylast]);
                    $conceptCode = mb_substr($conceptCode, 0, - $skuNumberCount) . $skuNumber;
                } else {
                    $conceptCode = $conceptCode . '-' . 1;
                }
            }
        }
        
        if ($type == 'P') {
            //Traer inventarios/depositos
            $inventaries = $this->inventaryService->getInventaries(0);
        
            $stock = [];
        
            foreach($inventaries as $inventary){
                $stock[] = ['stock' => 0, 'inventary' => $inventary['IDInventario']];
            }
        }

        //['name' => 'Remera S rojo Flores', 'sku' => 'REME-roj-S-Flo']
        return [
            'id' => $id,
            'name' => $conceptName,
            'status' => $status,
            'code' => $conceptCode,
            'barcode' => null,
            'oemCode' => null,
            'internalCost' => null,
            'profitability' => null,
            'unitPrice' => 0,
            'iva' => $iva,
            'ivaRateId' => $ivaRateId,
            'minStock' => null,
            'stock' => ($type == 'P') ? $stock:null,
            'childrenAttributes' => $attributeInfo
            ];

    }
    
    private function showRedis(){
        return json_decode($this->redis->hGet(config('concepts.variant.step.redis.key'), JWTAuth::id()));
    }
    
    private function storeRedis($concepts){
        return $this->redis->hSet(config('concepts.variant.step.redis.key'), JWTAuth::id(), json_encode([$concepts]));
    }
    
    private function duplicateSKU($variants){

        $SKU_duplicated = collect($variants)->map(function ($variant) {
            return $variant['code'];
        })->duplicates()->toArray();

        return $SKU_duplicated;

    }
}