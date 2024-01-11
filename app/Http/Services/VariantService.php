<?php

namespace App\Http\Services;

use App\Models\ConceptsAttributes;
use App\Models\Concept;
use App\Models\PriceHistorical;
use App\Models\Inventario;
use App\Models\ConceptStock;
use App\Http\Services\ProductService;
use App\Http\Services\ServiceConceptService;
use App\Http\Services\ConceptService;
use App\Http\Services\PriceHistoricalService;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\VariantRepository;
use App\Repositories\Mssql\PriceListRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
use Illuminate\Support\Facades\Log;

class VariantService extends Service
{
    public $errors;
    
    public function __construct(
            public ProductService $productService,
            public ServiceConceptService $ServiceConceptService,
            public ConceptService $conceptService,
            public VariantRepository $repositoryVariant,
            public AttributesRepository $repositoryAttribute,
            public PriceListRepository $priceList
            ){
        $this->errors = [];
    }
    
    public function store($payload){
        try{

            //Payload
            $time_start = microtime(true);
            $attributes = $payload['Atributo'];
            $variants = $payload['Variante'];
            unset($payload['ChildrenAttributes']);

            unset($payload['Id']);
            unset($payload['step']);
            unset($payload['unitPriceForAll']);
            unset($payload['ivaForAll']);
            if($payload['Tipo'] == 'S') unset($payload['stock']);

            $payload["PrecioUnitario"] = 0;
            $time_end = microtime(true);
            $readPayload = $time_end - $time_start;

            //Validation
            $time_start = microtime(true);
            $this->conceptsValidations($payload);
            $time_end = microtime(true);
            $conceptsValidation = $time_end - $time_start;

            $time_start = microtime(true);
            $this->attributes($attributes, null, null);
            $time_end = microtime(true);
            $attributesValidation = $time_end - $time_start;

            $time_start = microtime(true);
            $this->childconcepts($variants, null, $payload);
            $time_end = microtime(true);
            $childconceptsValidation = $time_end - $time_start;

            $time_start = microtime(true);
            $this->checkErrors($this->errors);
            $time_end = microtime(true);
            $checkErrorsValidation = $time_end - $time_start;
            
            unset($payload['Atributo']);
            unset($payload['Variante']);

            //Create
            $time_start = microtime(true);
            $type = $payload['Tipo'];
            
            if($payload['Tipo'] == 'P') $payload['Tipo'] = config('concepts.variant.step.productType');
            if($payload['Tipo'] == 'S') $payload['Tipo'] = config('concepts.variant.step.serviceType');

            $parentConcept = $type == 'P' ? $this->productService->store($payload, true)['id']:$this->ServiceConceptService->store($payload, true)['id']; #Concepto Padre
            $time_end = microtime(true);
            $conceptStore = $time_end - $time_start;

            $time_start = microtime(true);
            $payload['Tipo'] = $type;
            $childConcepts = $this->childconcepts($variants, $parentConcept, $payload, true); #Conceptos Hijos/Variantes
            $time_end = microtime(true);
            $childconceptsStore = $time_end - $time_start;

            $time_start = microtime(true);
            //$attributes = $this->attributes($attributes, $parentConcept, true); #Atributos
            $time_end = microtime(true);
            $attributesStore = $time_end - $time_start;
            $totalTime = $readPayload + $conceptsValidation + $attributesValidation + $childconceptsValidation +
                         $checkErrorsValidation + $conceptStore + $childconceptsStore + $attributesStore;
            
            return [
                'parentConcept' => $parentConcept,
                'childConcepts' => $childConcepts,
                'attributes' => $attributes,
                'time' => [
                    'payload' => $readPayload,
                    'validations' => [
                    'conceptsValidation' => $conceptsValidation,
                    'attributesValidation' => $attributesValidation,
                    'childconceptsValidation' => $childconceptsValidation,
                    '$checkErrorsValidation' => $checkErrorsValidation
                    ],
                'store'       => [
                    'conceptStore' => $conceptStore,
                    'childconceptsStore' => $childconceptsStore,
                    'attributesStore' =>$attributesStore
                    ],
                    'total' => $totalTime
                ]
            ];
            
        } catch (Exception $ex) {
            Log::info('storeVariants', $ex);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function childconcepts($concepts, $conceptId, $payload, $save = false){

        $childConcepts = [];
        $stocks = [];

        foreach($concepts as $concept) {
                //Apartir del concepto padre se crea el concepto hijo
                if($save) {
                    $id = $concept['Id'];
                    unset($concept['Id']);

                    $childrenAttributes[$id] = $concept['ChildrenAttributes'];
                    unset($concept['ChildrenAttributes']);

                    $concept['Tipo'] = $payload['Tipo'];
                    $concept['Descripcion'] = isset($concept['Descripcion']) ? $concept['Descripcion'] : null;
                    $concept['IDMoneda'] = $payload['IDMoneda'];
                    $concept['Observaciones'] = isset($concept['Observaciones']) ? $concept['Descripcion'] : null;;
                    $concept['IDPersona'] = $payload['IDPersona'];
                    $concept['IDRubro'] = $payload['IDRubro'];
                    $concept['IDSubRubro'] = $payload['IDSubRubro'];
                    $concept['IDPlanDeCuentaCompras'] = $payload['IDPlanDeCuentaCompras'];
                    $concept['IDPlanDeCuentaVentas'] = $payload['IDPlanDeCuentaVentas'];
                    $concept['IDPlanDeCuentaMercaderia'] = $payload['IDPlanDeCuentaMercaderia'];
                    $concept['Visible'] = $payload['Visible'];
                    $concept['MostrarDetallado'] = $payload['MostrarDetallado'];
                    $concept['ConDespacho'] = $payload['ConDespacho'];
                    $concept['AplicaRG5329'] = $payload['AplicaRG5329'];
                    $concept['IDConceptoPadre'] = $conceptId;
                    $concept['fechaAlta'] = $this->parseTimestamp(date("Y-m-d H:i:s"));
                    $concept['Iva'] = (float)$concept['Iva'];
                    $concept['Estado'] = $payload['Estado'] == 'I' ? $payload['Estado'] :  $concept['Estado'];

                    if($payload['Tipo'] == 'P') $stocks[strtoupper($concept['Codigo'])] = $concept['stock'];
                    if($payload['Tipo'] == 'P') unset($concept['stock']);
                    if($payload['Tipo'] == 'S' && isset($concept['stock'])) unset($concept['stock']);

                    $this->conceptService->sanitize($concept);

                    $concept['CostoInterno'] = (float)$concept['CostoInterno'];
                    $concept['Rentabilidad'] = (float)$concept['Rentabilidad'];
                    $concept['PrecioUnitario'] = (float)$concept['PrecioUnitario'];
                    $concept['PrecioFinal'] = (float)$concept['PrecioFinal'];

                    $childConcepts[$id] = $concept;
                } else {
                    if($payload['Tipo'] == 'P') {
                        foreach($concept['stock'] as $stock){
                            $stocks[$stock['inventary']] = $stock['inventary'];
                        }
                    }
                }

        }

        if($save) {
            //Guardado de conceptos hijos
            collect($childConcepts)->chunk(50)->each(function ($concepts) {
                Concept::insert($concepts->toArray()); //SQLServer limita BULK INSERT a 2100 parametros

            });
            
            $concepts_get = Concept::where('IDConceptoPadre', $conceptId)->get();

            $i = 0;
            foreach($concepts_get as $concept) {
                //Guardado de ConceptoAtributo 
                $this->attributes($childrenAttributes[$i], $conceptId,$concept->IDConcepto, true);
                $i++;

                //Guardado de lista de precio e historial
                $this->priceList->insertConceptProcedure($concept->IDConcepto);
                PriceHistorical::create(PriceHistoricalService::setPriceHistorical($concept));

                if ($concept['Estado'] != "A"){
                    $integrationPubConfig = new IntegrationPubConfigRepository();
                    $integrationPubConfig->updateIntegrationByConcept($concept->IDConcepto);                    
                }

                //Guardado de Stock
                if($concept->Tipo == 'P') {
                    ConceptStock::insert($this->createZeroStock($concept));

                    $stock = $stocks[$concept->Codigo];
                    if(count($stock) > 0) ConceptStock::insert($this->createStock($concept->toArray(), $stock));
                }

            }

            return  $concepts_get->pluck('IDConcepto');
        }

        if(!$save)$this->stockValidations($stocks);
    }
    
    public function attributes($attributes, $concept, $childrenId, $save = false){
        $attributesSave = [];
        $attributesId = [];
        $attributesItemsId = [];
            
        foreach($attributes as $attribute){

            if(!$save) {
                $attributesId[] = $attribute['id'];
                $attributesItemsId[] = $attribute['item'];
            } else {
                $attributesSave[] = [
                    'IDAtributo' => $attribute['id'],
                    'IDItemsAtributo' => $attribute['item'],
                    'IDConcepto' => $concept,
                    'FechaCreado' => $this->parseTimestamp(date("Y-m-d H:i:s")),
                    'IDConceptoHijo' => $childrenId
                ];       
            }
        }

        if($save) {
            ConceptsAttributes::insert($attributesSave);
            return ConceptsAttributes::where('IDConcepto', $concept)->pluck('IDConceptoAtributo');
        }

        if(!$save) $this->attributesValidations($attributesId, $attributesItemsId);

    }
    
    public function conceptsValidations($payload){

        $skus[] = $payload['Codigo'];
        
        if ($payload['Variante']) {
            foreach($payload['Variante'] as $variante){
                $skus[] = $variante['Codigo'];
            }
        }
        
        if(Concept::whereIn('Codigo', $skus)->first()) $this->errors = [...$this->errors, 'SKU_DUPLICATED'];

        if(!\App\Models\Heading::where('IDRubro', $payload['IDRubro'])->whereNull('IDRubroPadre')->first()) $this->errors = [...$this->errors, 'HEADING_NOT_FOUND'];
        if(($payload['IDSubRubro'] ?? null) && !\App\Models\Heading::where('IDRubro', $payload['IDSubRubro'])->where('IDRubroPadre', $payload['IDRubro'])->first()) $this->errors = [...$this->errors, 'SUBHEADING_NOT_FOUND'];

        if (!\App\Models\Currency::where('IDMoneda', $payload['IDMoneda'])->first())
            $this->errors = [...$this->errors, 'CURRENCY_NOT_FOUND'];
        else
            if(!\App\Models\Currency::where('IDMoneda', $payload['IDMoneda'])->first()->Activa) $this->errors = [...$this->errors, 'CURRENCY_NOT_ACTIVATE'];

        if(($payload['IDPersona'] ?? null) && !\App\Models\Persona::where('IDPersona', $payload['IDPersona'])->user()->first()) $this->errors = [...$this->errors, 'PROVIDER_NOT_FOUND'];

        if(JWTAuth::user()->UsaPlanCorporativo){
            if(($payload['IDPlanDeCuentaCompras'] ?? null) && !\App\Models\PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaCompras'])->first()) $this->errors = [...$this->errors, 'PURCHASE_PLAN_NOT_FOUND'];
            if(($payload['IDPlanDeCuentaVentas'] ?? null) && !\App\Models\PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaVentas'])->first()) $this->errors = [...$this->errors, 'SALE_PLAN_NOT_FOUND'];
            if(($payload['IDPlanDeCuentaMercaderia'] ?? null) && !\App\Models\PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaMercaderia'])->first()) $this->errors = [...$this->errors, 'MERCHANDISE_PLAN_NOT_FOUND'];
        }

    }
    
    private function stockValidations($stock){
        $stock = $stock ?? [];
        if(\App\Models\Inventario::where('IDUsuario', JWTAuth::id())->whereIn('IDInventario', $stock)->active()->count() != count($stock)) $this->errors = [...$this->errors, 'INVENTARY_NOT_FOUND'];
    }
    
    private function attributesValidations($attributesId, $attributesItemsId){

        $attributesIdUnique = array_unique($attributesId);
        $countAttributes = count($attributesIdUnique);
        $countAttributesItems = count($attributesItemsId);
        $modelAttributes = \App\Models\Attributes::whereIn('IDAtributo', $attributesIdUnique)->get();
        $modelAttributesItems = \App\Models\ItemsAttribute::whereIn('IDItemsAtributos', $attributesItemsId)->get();

        if($modelAttributes->where('Activo', false)->first()) $this->errors = [...$this->errors, 'ATTRIBUTE_DISABLED'];
        if($countAttributes > 3) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_MAX']; //Cantidad maxima de atributos que se pueden tener
        if($modelAttributes->count() != $countAttributes) $this->errors = [...$this->errors, 'ATTRIBUTE_NOT_EXISTS'];
        if($modelAttributesItems->count() != $countAttributesItems) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_NOT_EXISTS'];
        
        foreach($attributesIdUnique as $attrId){
            if($modelAttributesItems->where('IDAtributo', $attrId)->count() != array_count_values($attributesId)[$attrId]) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_UNLINKED'];
            if($modelAttributesItems->where('IDAtributo', $attrId)->where('Activo', false)->first()) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_DISABLED'];
        }

    }

    private function createStock($concept, $stocks){

        $conceptStockPayload = [];

        foreach ($stocks as $stock) {
            $conceptStockPayload[] = [
                "IDConcepto" => $concept['IDConcepto'],
                "Stock" => (float)$stock['stock'] ?? 0,
                "Reserva" => 0,
                "IDInventario" => $stock['inventary'],
                "StockMinimo" => $concept['StockMinimo'] ? $concept['StockMinimo']:0
            ];
        }
        
        return $conceptStockPayload;

    }
    
    private function createZeroStock($concept){

        $inventaries = Inventario::where('IDUsuario', $concept['IDUsuario'])->get();

        $conceptStockPayload = [];

        foreach($inventaries as $inventary){
            $conceptStockPayload = [
                "IDConcepto" => $concept['IDConcepto'],
                "Stock" => 0,
                "Reserva" => 0,
                "IDInventario" => $inventary->IDInventario,
                "StockMinimo" => $concept['StockMinimo']
            ];
        }

        return $conceptStockPayload;

    }

    public function index($queryParams){
        $this->defaultLimit($queryParams['limit'] ?? null);
        $query = $this->repositoryVariant->getVariants($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();   
    }

    public function show($id){
        $concept = $this->repositoryVariant->getVariant($id);
        if(!$concept) throw new ContabiliumException('ENTITY_NOT_FOUND');

        $attributesIds = $concept->conceptsAttributes->pluck('IDAtributo')->unique();
        $attributes = $this->repositoryAttribute->getsByIdsWhitItems($attributesIds)->get();
        $concept->attributes = $attributes;
        
        return $concept;
    }
}