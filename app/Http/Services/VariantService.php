<?php

namespace App\Http\Services;

use App\Models\ConceptsAttributes;
use App\Models\Concept;
use App\Models\PriceHistorical;
use App\Models\Inventario;
use App\Models\ConceptStock;
use App\Models\ComboConcept;
use App\Http\Services\ProductService;
use App\Http\Services\ServiceConceptService;
use App\Http\Services\ConceptService;
use App\Http\Services\PriceHistoricalService;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\VariantRepository;
use App\Repositories\Mssql\PriceListRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;
use App\Repositories\Redis\OpnRedis;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
use App\Repositories\Mongo\LimitationsMongoRepository;
use Illuminate\Support\Facades\Log;
use App\Repositories\Mssql\ConceptsRepository;

class VariantService extends Service
{
    public $errors;
    private $attributesSave;

    //Logica para freemium
    private bool $isStore;
    private bool $freemium;
    private $limitation;
    private int $limitationUsages;
    private int $available;
    
    public function __construct(public ProductService $productService,
            public ServiceConceptService $ServiceConceptService,
            public ConceptService $conceptService,
            public ConceptsRepository $conceptRepository,
            public VariantRepository $repositoryVariant,
            public AttributesRepository $repositoryAttribute,
            public PriceListRepository $priceList,
            public OpnRedis $opnRedis)
    {
        $this->errors = [];
        $this->attributesSave = [];

        //freemium
        $this->isStore = false;
        $this->limitation = null;
        $this->freemium = false;
        $this->available = 0;
        if (!JWTAuth::guest() && JWTAuth::hasLimitations()){
            $this->limitation = new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country());
            $this->available = $this->limitation->getLimitationUsages('skus');
            $this->freemium = true;
        }
        $this->limitationUsages = 0;
    }
    
    public function store($payload, $isJob = null){
        //Valida que tenga usos y avisa que es una creacion
        throw_if($this->freemium && $this->available < 2 && $payload['Estado'] == 'A', new ContabiliumException('NO_USAGES'));
        $this->isStore = true;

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
            unset($payload['Edit']);
            unset($payload['inUse']);
            unset($payload['stock']);

            $payload["PrecioUnitario"] = 0;
            $payload["Visible"] = true;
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
            if($isJob && !empty($this->errors[0]))
                return $this->checkErrors($this->errors, $isJob);
            else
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

            //$time_start = microtime(true);
            //$attributes = $this->attributes($attributes, $parentConcept, true); #Atributos
            //$time_end = microtime(true);
            //$attributesStore = $time_end - $time_start;
            $totalTime = $readPayload + $conceptsValidation + $attributesValidation + $childconceptsValidation +
                         $checkErrorsValidation + $conceptStore + $childconceptsStore;

            return [
                'parentConcept' => $parentConcept,
                'childConcepts' => $childConcepts,
                'conceptAttributes' => $this->attributesSave,
                'time' => [
                    'payload' => $readPayload,
                    'validations' => [
                    'conceptsValidation' => $conceptsValidation,
                    'attributesValidation' => $attributesValidation,
                    'childconceptsValidation' => $childconceptsValidation,
                    '$checkErrorsValidation' => $checkErrorsValidation
                    ],
                'store' => [
                    'conceptStore' => $conceptStore,
                    'childconceptsStore' => $childconceptsStore,
                    //'attributesStore' => $this->attributesSave
                    ],
                    'total' => $totalTime
                ]
            ];
            
        } catch (Exception $ex) {
            Log::info('storeVariants', $ex);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function update($payload, $id, $isJob = null) {
        try{
            //Payload
            $attributes = $payload['Atributo'];
            $variants = $payload['Variante'];
            unset($payload['ChildrenAttributes']);

            unset($payload['Id']);
            unset($payload['step']);
            unset($payload['unitPriceForAll']);
            unset($payload['ivaForAll']);
            unset($payload['Edit']);
            unset($payload['inUse']);
            unset($payload['stock']);

            $payload["PrecioUnitario"] = 0;

            //Validations
            $this->conceptsValidations($payload, $id);
            $this->attributes($attributes, null, null);
            $this->childconcepts($variants, $id, $payload);
            if($isJob && !empty($this->errors[0]))
                return $this->checkErrors($this->errors, $isJob);
            else
                $this->checkErrors($this->errors);
            //$this->checkErrors($this->errors);
             
            unset($payload['Atributo']);
            unset($payload['Variante']);

             //Update
            $parentConcept = $payload['Tipo'] == config('concepts.variant.step.productType') ? $this->productService->update($payload, $id, true)['id']:$this->ServiceConceptService->update($payload, $id, true)['id']; #Concepto Padre

            //Se quita un uso por la actualizacion del padre;
            if ($this->freemium && $payload['Estado'] == 'A') $this->available -= 1;
            $childConcepts = $this->childconcepts($variants, $id, $payload, true); #Conceptos Hijos/Variantes
            
            return [
                'parentConcept' => $parentConcept,
                'childConcepts' => $childConcepts,
                'conceptAttributes' => $this->attributesSave
            ];

        } catch (Exception $ex) {
            Log::info('storeVariants', $ex);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    public function childconcepts($concepts, $conceptId, $payload, $save = false){
        $childConcepts = [];
        $childConceptsEdit = [];
        $childrenAttributes = [];
        $stocks = [];
        $attresult = [];
        $result = [];

        $maxLimitations = 0;

        foreach ($concepts as $concept) {
            //Apartir del concepto padre se crea el concepto hijo

            if ($payload['Tipo'] == 'V') $payload['Tipo'] = 'P';
            if ($payload['Tipo'] == 'G') $payload['Tipo'] = 'S';

            if ($save) {
                $new = isset($concept['Edit']) ? false : true; //Es una variante nueva

                if ($payload['Estado'] == 'I') $concept['Edit'] = true; //Concepto padre desactiva las variantes

                if (isset($concept['Edit']) && !$concept['Edit'])
                    continue; //La variante no se edita ni se guarda

                $id = $concept['Id'];
                unset($concept['Id']);

                //Atributos solamente se guardan cuando son variantes nuevas
                if ($new) $childrenAttributes[$concept['Codigo']] = $concept['ChildrenAttributes'];
                unset($concept['ChildrenAttributes']);

                $concept['Tipo'] = $payload['Tipo'];
                $concept['Descripcion'] = isset($concept['Descripcion']) ? $concept['Descripcion'] : null;
                $concept['IDMoneda'] = $payload['IDMoneda'];
                $concept['Observaciones'] = isset($concept['Observaciones']) ? $concept['Observaciones'] : null;;
                $concept['IDPersona'] = $payload['IDPersona'];
                $concept['IDRubro'] = $payload['IDRubro'];
                $concept['IDSubRubro'] = $payload['IDSubRubro'];
                $concept['IDPlanDeCuentaCompras'] = $payload['IDPlanDeCuentaCompras'];
                $concept['IDPlanDeCuentaVentas'] = $payload['IDPlanDeCuentaVentas'];
                $concept['IDPlanDeCuentaMercaderia'] = $payload['IDPlanDeCuentaMercaderia'];
                $concept['MostrarDetallado'] = $payload['MostrarDetallado'];
                $concept['ConDespacho'] = $payload['ConDespacho'];
                $concept['AplicaRG5329'] = $payload['AplicaRG5329'];
                $concept['IDConceptoPadre'] = $conceptId;
                $concept['fechaAlta'] = $this->parseTimestamp(date("Y-m-d H:i:s"));
                $concept['Iva'] = (float)$concept['Iva'];
                $concept['Estado'] = $payload['Estado'] == 'I' ? $payload['Estado'] : $concept['Estado'];
                $concept['CodigoProveedor'] = $concept['CodigoProveedor'] ?? null;

                if ($new && $payload['Tipo'] == 'P') $stocks[strtoupper($concept['Codigo'])] = $concept['stock'];
                if (isset($concept['stock'])) unset($concept['stock']);

                $this->conceptService->sanitize($concept);

                $concept['CostoInterno'] = (float)$concept['CostoInterno'];
                $concept['Rentabilidad'] = (float)$concept['Rentabilidad'];
                $concept['PrecioUnitario'] = (float)$concept['PrecioUnitario'];
                $concept['PrecioFinal'] = (float)$concept['PrecioFinal'];

                if ($new) {
                    unset($concept['Edit']);
                    $childConcepts[$id] = $concept;
                } else {
                    //Evita actualizar mas de los permitidos
                    if ($this->freemium && $concept['Estado'] == 'A' && $maxLimitations > $this->limitation->getSpecificLimitation('skus')['max'])
                        continue;

                    $childConceptsEdit[$id] = $concept;

                    //Se agregan usos a las limitaciones
                    if ($concept['Estado'] == 'A') $maxLimitations += 1;
                }
            } else {
                if ($payload['Tipo'] == 'P') {
                    if (isset($concept['Edit'])) continue; //Las variantes editables no guardan stock
                    foreach ($concept['stock'] as $stock) {
                        $stocks[$stock['inventary']] = $stock['inventary'];
                    }
                }
            }
        }

        if ($save) {
            //Edicion de conceptos hijos
            if ($childConceptsEdit) { //Edicion de conceptos hijos
                foreach ($childConceptsEdit as $id => $concept) {
                    if ($concept['Edit']) {
                        
                        if (isset($concept['stock'])) unset($concept['stock']);
                        unset($concept['Edit']);

                        $result[] = $id;

                        ComboConcept::where("IDConceptoCombo", $id)->delete();

                        $conceptDb = $this->conceptRepository->getConceptWithRelations($id);
                        $conceptUpdate = $this->conceptService->update($conceptDb, $concept, $id, true);
                        if($conceptUpdate) $this->opnRedis->notifyChange($conceptDb->IDConcepto); //Si no tiene limitation se ejecuta OPN
                    }
                }
            }

            //Se agrega la logica de Freemium
            if ($this->freemium && $payload['Estado'] == 'A') {
                $this->freeValidation($childConcepts);
            }

            if ($childConcepts) {
                //Guardado de conceptos hijos
                collect($childConcepts)->chunk(50)->each(function ($concepts) {
                    Concept::insert($concepts->toArray()); //SQLServer limita BULK INSERT a 2100 parametros
                });

                //Guardamos los usos
                if ($this->freemium) $this->limitation->addLimitationUsage('skus', JWTAuth::plan(), $this->limitationUsages);

                //Trae los conceptos guardados
                $concepts_get = Concept::whereIn('Codigo', collect($childConcepts)->pluck('Codigo')->toArray())->get();

                foreach ($concepts_get as $concept) {
                    //Guardado de ConceptoAtributo
                    $attresult = array_merge($attresult, $this->attributes($childrenAttributes[$concept->Codigo], $conceptId, $concept->IDConcepto, true));

                    //TODO: MEJORA, se puede utilizar el metodo: $this->conceptService->store($concept);
                    //Guardado de lista de precio e historial
                    $this->priceList->insertConceptProcedure($concept->IDConcepto);
                    PriceHistorical::create(PriceHistoricalService::setPriceHistorical($concept));

                    if ($concept['Estado'] != "A") {
                        $integrationPubConfig = new IntegrationPubConfigRepository();
                        $integrationPubConfig->updateIntegrationByConcept($concept->IDConcepto);
                    }

                    //Guardado de Stock
                    if ($concept->Tipo == 'P') ConceptStock::insert($this->createStock($concept, $stocks[$concept->Codigo]));

                }

                //Resultado de atributos
                $this->attributesSave[] = ConceptsAttributes::whereIn('IDConceptoHijo', collect($attresult)->pluck('IDConceptoHijo')->toArray())->pluck('IDConceptoAtributo');
                //Resultado de variantes/conceptos hijos
                $result = array_merge($result, $concepts_get->pluck('IDConcepto')->toArray());
            }

        } else {
            $this->stockValidations($stocks);
        }

        return  $result;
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
            return $attributesSave;
        }

        if(!$save) $this->attributesValidations($attributesId, $attributesItemsId);

    }
    
    public function conceptsValidations($payload, $id = false){
        if($id){ //Update

            if(!$this->conceptRepository->getConceptWithRelations($id)) $this->errors = [...$this->errors, 'ENTITY_NOT_FOUND'];
            if(!$this->repositoryVariant->getParentConcept($id)) $this->errors = [...$this->errors, 'CONCEPT_NOT_PARENT'];
            if($this->conceptRepository->duplicateCode($payload['Codigo'], $id)) $this->errors = [...$this->errors, 'SKU_DUPLICATED'];

            if ($payload['Variante']) {
                foreach($payload['Variante'] as $variante){
                    if(isset($variante['Edit'])){
                        if(!$this->conceptRepository->getConceptWithRelations($variante['Id']))
                            $this->errors = [...$this->errors, 'ENTITY_NOT_FOUND'];
                    }
                    if($this->conceptRepository->duplicateCode($variante['Codigo'], $variante['Id']))
                            $this->errors = [...$this->errors, 'SKU_DUPLICATED'];
                }
            }

        } else { //Store

            $skus[] = $payload['Codigo'];
        
            if ($payload['Variante']) {
                foreach($payload['Variante'] as $variante){
                    $skus[] = $variante['Codigo'];
                }
            }

            if(Concept::whereIn('Codigo', $skus)->first()) $this->errors = [...$this->errors, 'SKU_DUPLICATED'];

        }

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

        if($payload['IDTasaIva'] && !\App\Models\Rate::where('IDTasaIva', $payload['IDTasaIva'])->first()) $this->errors = [...$this->errors, 'CONCEPT_RATE_ERROR'];
        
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
        if($countAttributes > config('concepts.variant.attribute_max')) $this->errors = [...$this->errors, 'ATTRIBUTE_MAX']; //Cantidad maxima de atributos que se pueden tener
        if($modelAttributes->count() != $countAttributes) $this->errors = [...$this->errors, 'ATTRIBUTE_NOT_EXISTS'];
        if($modelAttributesItems->count() != $countAttributesItems) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_NOT_EXISTS'];
        
        foreach($attributesIdUnique as $attrId){
            if($modelAttributesItems->where('IDAtributo', $attrId)->count() != array_count_values($attributesId)[$attrId]) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_UNLINKED'];
            if($modelAttributesItems->where('IDAtributo', $attrId)->where('Activo', false)->first()) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_DISABLED'];
        }

    }

    private function createStock($concept, $stocks){
        //Para la optimizacion de velocidad no se pudo usar el mismo metodo para producto unico (va mas lento)
        $conceptStockPayload = [];
        $stocksCollect = collect($stocks);
        
        $inventaries = Inventario::where('IDUsuario', $concept->IDUsuario)->get();
            
        foreach($inventaries as $inventary){

            $stock = $stocksCollect->where('inventary', $inventary->IDInventario)->first();
            $stock = $stock ? $stock['stock']:0;
            
            $conceptStockPayload[] = [
                "IDConcepto" => $concept->IDConcepto,
                "IDInventario" => $inventary->IDInventario,
                "Stock" => (float)$stock,
                "StockMinimo" => $concept->StockMinimo ?? 0,
                "Reserva" => 0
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

    public function authorizeDelete()
    {
        // Validación de autenticación
        if (JWTAuth::guest()) {
            throw new ContabiliumException('UNAUTHORIZED');
        }

        if(!(JWTAuth::hasRole('CUSTOMERS_SALES') || JWTAuth::hasPermission([38,39])) || JWTAuth::hasPlan("Basic")) {
            throw new ContabiliumException('UNAUTHORIZED'); 
        }

        return true;
    }
    
    public function delete($conceptId, $force = false){
        
        $this->authorizeDelete();

        if (!is_numeric($conceptId) || intval($conceptId) != $conceptId) {
            throw new ContabiliumException('CONCEPT_PARAM_INT');
        }

        //traer concepto padre
        if(!$concept = Concept::where('IDConcepto', $conceptId)->first())
            throw new ContabiliumException('CONCEPT_NOT_FOUND');

        //comprueba si es una variante
        if(!in_array($concept->Tipo, [config('concepts.variant.step.productType'), config('concepts.variant.step.serviceType')]))
            throw new ContabiliumException('CONCEPT_TYPE_DISTINCT');
        
        //traer conceptos hijos (tanto activos como inactivos)
        $variants = Concept::where('IDConceptoPadre', $conceptId)->get();

        // Validación adicional: si no hay variantes y el padre ya está inactivo, no hay nada para eliminar/inactivar
        if (
            $concept->Estado === 'I' &&
            $variants->every(fn($v) => $v->Estado === 'I') &&
            $this->checkIfAnyVariantHasMovements($variants)
        ) {
            throw new ContabiliumException('NO_CONCEPTS_TO_DELETE_OR_INACTIVATE');
        }

        if(!$variants->toArray() && $force) $this->conceptRepository->deleteConcept($concept);
        if(!$variants->toArray() && !$force) throw new ContabiliumException('ENTITY_CHILD_NOT_FOUND');

        $hasAnyVariantWithMovements = $this->checkIfAnyVariantHasMovements($variants);
        
        $isInactivated = false;
        $isDeleted = false;
        //si tienen comprobantes, presupuestos, combos, etc solo se desactivan no se borran
        if ($hasAnyVariantWithMovements) {
            $this->inactivateFamily($concept, $conceptId);
            $isInactivated = true;
        } else {
            $this->deleteFamily($concept, $variants, $conceptId);
            $isDeleted = true;
        }
        
        if (JWTAuth::hasLimitations())
            $this->limitation->subtractLimitationUsage('skus', JWTAuth::plan(), $variants->count() + 1); //Elimna usos

        if($isInactivated) return ['status' => 'inactivated'];
        if($isDeleted) return ['status' => 'deleted'];
    }

    private function checkIfAnyVariantHasMovements($variants): bool
    {
        foreach($variants as $variant) {
            $conceptValidate = $this->conceptRepository->getConceptToDelete($variant->IDConcepto);
            
            if($this->hasPurchaseOrCombo($conceptValidate)) {
                return true;
            }
        }
        return false;
    }

    private function inactivateFamily($concept, $conceptId): void
    {
        $concept->Estado = 'I';
        $concept->save();
        
        // Inactivar todas las variantes (tanto las que tienen movimientos como las que no)
        Concept::where('IDConceptoPadre', $conceptId)->update(['Estado' => 'I']);
        
        // Inactivar combos que contengan las variantes inactivadas
        $this->inactivateCombosWithVariants($conceptId);

        // Actualizar ConfiguracionPublicacionIntegracion - set IDConcepto=null para variantes inactivadas
        $variants = Concept::where('IDConceptoPadre', $conceptId)->get();
        foreach ($variants as $variant) {
            \DB::table('ConfiguracionPublicacionIntegracion')
                ->where('IDConcepto', $variant->IDConcepto)
                ->update(['IDConcepto' => null]);
        }
        // También actualizar para el concepto padre
        \DB::table('ConfiguracionPublicacionIntegracion')
            ->where('IDConcepto', $conceptId)
            ->update(['IDConcepto' => null]);
    }

    private function deleteFamily($concept, $variants, $conceptId): void
    {
        $attributes = ConceptsAttributes::where('IDConcepto', $conceptId)->get();

        if($attributes->toArray()) $attributes->each->delete();
        
        foreach($variants as $variant) {
            $this->conceptRepository->deleteConcept($variant);
        }

        $this->conceptRepository->deleteConcept($concept);

        // Actualizar ConfiguracionPublicacionIntegracion - set IDConcepto=null para variantes eliminadas
        foreach ($variants as $variant) {
            \DB::table('ConfiguracionPublicacionIntegracion')
                ->where('IDConcepto', $variant->IDConcepto)
                ->update(['IDConcepto' => null]);
        }
        // También actualizar para el concepto padre
        \DB::table('ConfiguracionPublicacionIntegracion')
            ->where('IDConcepto', $conceptId)
            ->update(['IDConcepto' => null]);
    }
    
    public function deleteAll(){
        // Validación de autenticación
        $this->authorizeDelete();

        $getConcepts = Concept::whereIn('Tipo', [config('concepts.variant.step.productType'), config('concepts.variant.step.serviceType')])
                ->where('IDUsuario', JWTAuth::id())
                ->get();

        if ($getConcepts->isEmpty()) {
            throw new ContabiliumException('NO_CONCEPTS_TO_DELETE_OR_INACTIVATE');
        }

        $variantsCount = 0;
        $totalToInactivate = 0;
        $totalToDelete = 0;
        $usosADevolver = 0;

        $getConcepts->chunk(config('concepts.variant.delete_chunk'))->each(function ($concepts) use (&$variantsCount, &$totalToInactivate, &$totalToDelete, &$usosADevolver) {
            $variants = Concept::whereIn('IDConceptoPadre', $concepts->pluck('IDConcepto')->toArray())->get();
            $variantsCount = $variants->count();

            $conceptValidate = Concept::with([
                'purchaseOrdersDetail', 'purchaseRetail', 'budgetDetail', 'vouchersDetail',
                'saleOrderDetail', 'paymentsDetail', 'deliveryNoteDetail', 'combo', 'comboItems'
            ])->whereIn('IDConcepto', $variants->pluck('IDConcepto')->toArray())->get();

            $familyActions = $this->determineFamilyActions($concepts, $variants, $conceptValidate);

            // Validar si todos los conceptos a inactivar ya estaban inactivos
            $allToInactivateAreInactive = !empty($familyActions['inactivate']) && collect($familyActions['inactivate'])->every(function($concept) {
                return $concept->Estado === 'I';
            });
            if ($allToInactivateAreInactive && empty($familyActions['delete'])) {
                throw new ContabiliumException('NO_CONCEPTS_TO_DELETE_OR_INACTIVATE');
            }

            $totalToInactivate += count($familyActions['inactivate']);
            $totalToDelete += count($familyActions['delete']);
            $this->processFamilyActions($familyActions, $variants);

            // Calcular usos a devolver por conceptos padres activos eliminados
            foreach ($familyActions['delete'] as $parentConcept) {
                if ($parentConcept->Estado === 'A') {
                    $usosADevolver++;
                }
                // Calcular usos a devolver por variantes activas eliminadas
                $parentVariants = $variants->where('IDConceptoPadre', $parentConcept->IDConcepto);
                foreach ($parentVariants as $variant) {
                    if ($variant->Estado === 'A') {
                        $usosADevolver++;
                    }
                }
            }
            // Calcular usos a devolver por conceptos padres activos inactivados
            foreach ($familyActions['inactivate'] as $parentConcept) {
                if ($parentConcept->Estado === 'A') {
                    $usosADevolver++;
                }
                // Calcular usos a devolver por variantes activas inactivadas
                $parentVariants = $variants->where('IDConceptoPadre', $parentConcept->IDConcepto);
                foreach ($parentVariants as $variant) {
                    if ($variant->Estado === 'A') {
                        $usosADevolver++;
                    }
                }
            }
        });

        if ($totalToInactivate === 0 && $totalToDelete === 0) {
            throw new ContabiliumException('NO_CONCEPTS_TO_DELETE_OR_INACTIVATE');
        }

        //Limitaciones: solo devolver usos por variantes activas eliminadas o inactivadas
        if (JWTAuth::hasLimitations() && $usosADevolver > 0)
            $this->limitation->subtractLimitationUsage('skus', JWTAuth::plan(), $usosADevolver);

        return [
            'inactivated' => $totalToInactivate,
            'deleted' => $totalToDelete
        ];
    }

    private function determineFamilyActions($concepts, $variants, $conceptValidate): array
    {
        $conceptsToInactivate = [];
        $conceptsToDelete = [];

        // Agrupar variantes por concepto padre
        $variantsByParent = $variants->groupBy('IDConceptoPadre');

        foreach($concepts as $parentConcept) {
            $parentConceptId = $parentConcept->IDConcepto;
            $parentVariants = $variantsByParent->get($parentConceptId, collect());
            $hasAnyVariantWithMovements = $this->checkIfAnyVariantInBatchHasMovements($parentVariants, $conceptValidate);

            if ($hasAnyVariantWithMovements) {
                // Si alguna variante tiene movimientos, solo inactivar si está activo
                if ($parentConcept->Estado === 'A') {
                    $conceptsToInactivate[] = $parentConcept;
                }
                // Si está inactivo y tiene movimientos, no se puede eliminar ni inactivar (queda fuera)
            } else {
                // Si NO tiene movimientos, se puede eliminar aunque esté activo o inactivo
                $conceptsToDelete[] = $parentConcept;
            }
        }

        return [
            'inactivate' => $conceptsToInactivate,
            'delete' => $conceptsToDelete
        ];
    }

    private function checkIfAnyVariantInBatchHasMovements($parentVariants, $conceptValidate): bool
    {
        foreach($parentVariants as $variant) {
            $variantWithRelations = $conceptValidate->where('IDConcepto', $variant->IDConcepto)->first();
            if ($variantWithRelations && $this->hasPurchaseOrCombo($variantWithRelations)) {
                return true;
            }
        }
        return false;
    }

    private function processFamilyActions($familyActions, $variants): void
    {
        //si tienen comprobantes solo se desactivan no se borran
        if ($familyActions['inactivate']) {
            $this->inactivateConceptsBatch($familyActions['inactivate']);
        } 

        if ($familyActions['delete']) {
            $this->deleteConceptsBatch($familyActions['delete'], $variants);
        }
    }

    private function inactivateConceptsBatch($conceptsToInactivate): void
    {
        //-- Solo inactivar, NO borrar atributos
        $inactivateConceptCollection = collect($conceptsToInactivate);

        Concept::whereIn('IDConcepto', $inactivateConceptCollection->pluck('IDConcepto')->toArray())->update(['Estado' => 'I']);
        Concept::whereIn('IDConceptoPadre', $inactivateConceptCollection->pluck('IDConcepto')->toArray())->update(['Estado' => 'I']);
        
        // Inactivar combos que contengan las variantes inactivadas
        foreach ($inactivateConceptCollection as $concept) {
            if (in_array($concept->Tipo, [config('concepts.variant.step.productType'), config('concepts.variant.step.serviceType')])) {
                $this->inactivateCombosWithVariants($concept->IDConcepto);
            }
        }
        // No borrar atributos aquí
    }

    private function deleteConceptsBatch($conceptsToDelete, $variants): void
    {
        //traer conceptosAtributos
        $attributes = ConceptsAttributes::whereIn('IDConcepto', collect($conceptsToDelete)->pluck('IDConcepto')->toArray())->delete(); //-- Se borra conceptAttributes

        //si No tienen se procede al borrado
        $variantsByParent = $variants->groupBy('IDConceptoPadre');
        
        foreach($conceptsToDelete as $parentConcept) {
            $parentVariants = $variantsByParent->get($parentConcept->IDConcepto, collect());
            foreach($parentVariants as $variant) {
                $this->conceptRepository->deleteConcept($variant);
            }
            $this->conceptRepository->deleteConcept($parentConcept);
        }
    }

    private function hasPurchaseOrCombo($concept){
        foreach ([
            'purchaseRetail',
            'budgetDetail',
            'vouchersDetail',
            'saleOrderDetail',
            'paymentsDetail',
            'combo',
            'comboItems',
            'deliveryNoteDetail',
            'purchaseOrdersDetail'
        ] as $relation) {
            if ($concept->$relation && $concept->$relation->count() > 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Inactiva combos que contengan variantes inactivadas
     */
    private function inactivateCombosWithVariants($conceptId): void
    {
        // Obtener todas las variantes del concepto padre
        $variants = Concept::where('IDConceptoPadre', $conceptId)->get();
        
        // Para cada variante, buscar combos que la contengan
        foreach ($variants as $variant) {
            // Buscar combos que contengan esta variante como item
            $combosWithVariant = ComboConcept::where('IDConceptoItem', $variant->IDConcepto)
                ->pluck('IDConceptoCombo')
                ->unique();
            
            if ($combosWithVariant->isNotEmpty()) {
                // Obtener los combos que están activos antes de inactivarlos
                $activeCombos = Concept::whereIn('IDConcepto', $combosWithVariant->toArray())
                    ->where('Estado', 'A')
                    ->get();
                
                // Inactivar todos los combos que contengan esta variante
                Concept::whereIn('IDConcepto', $combosWithVariant->toArray())
                    ->update(['Estado' => 'I']);
                
                // Restar usos de limitaciones por combos inactivados
                if (JWTAuth::hasLimitations() && $activeCombos->isNotEmpty()) {
                    $this->limitation->subtractLimitationUsage('skus', JWTAuth::plan(), $activeCombos->count());
                }
            }
        }
    }

    private function freeValidation(&$payload){
        $available = $this->limitation->getLimitationUsages('skus');
        $usages = 0;
        foreach ($payload as $key => $variant) {
            if (!$available && $variant['Estado'] == 'A') unset($payload[$key]);
            
            if ($variant['Estado'] == 'A' && $available){
                $available -= 1;
                $usages += 1;
            }
        }

        $this->limitationUsages = $usages;
    }
    
}