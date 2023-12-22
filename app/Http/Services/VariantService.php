<?php

namespace App\Http\Services;

use App\Models\ConceptsAttributes;
use App\Providers\Addons\Facades\Transactions;
use App\Http\Services\ProductService;
use App\Http\Services\ServiceConceptService;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\ItemsAttributesRepository;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
use App\Repositories\Mssql\VariantRepository;
use Illuminate\Support\Facades\Log;

class VariantService extends Service
{
    public $errors;
    
    public function __construct(
            public ProductService $productService,
            public ServiceConceptService $conceptService,
            public VariantRepository $repositoryVariant,
            ){
        $this->errors = [];
    }
    
    public function store($payload){
        
        try{

            $attributes = $payload['Atributo'];
            $variants = $payload['Variante'];

            unset($payload['Id']);
            unset($payload['step']);
            unset($payload['unitPriceForAll']);
            unset($payload['ivaForAll']);
            if($payload['Tipo'] == 'S') unset($payload['stock']);

            $payload["PrecioUnitario"] = 0;

            //Validation
            $this->conceptsValidations($payload);
            $this->attributes($attributes, null);
            $this->childconcepts($variants, null, $payload);

            $this->checkErrors($this->errors);
            
            unset($payload['Atributo']);
            unset($payload['Variante']);

            //Create
            $type = $payload['Tipo'];
            
            if($payload['Tipo'] == 'P') $payload['Tipo'] = config('concepts.variant.step.productType');
            if($payload['Tipo'] == 'S') $payload['Tipo'] = config('concepts.variant.step.serviceType');

            $parentConcept = $type == 'P' ? $this->productService->store($payload, true)['id']:$this->conceptService->store($payload, true)['id']; #Concepto Padre

            $payload['Tipo'] = $type;
            
            $childConcepts = $this->childconcepts($variants, $parentConcept, $payload, true); #Conceptos Hijos/Variantes
            $attributes = $this->attributes($attributes, $parentConcept, true); #Atributos
                 
            return ['concept' => $parentConcept, 'atributes' => $attributes, 'variants' => $childConcepts];
            
        } catch (Exception $ex) {
            Log::info('storeVariants', $ex);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function childconcepts($concepts, $conceptId, $payload, $save = false){

        $childConcepts = [];

        foreach($concepts as $concept) {
                //Apartir del concepto padre se crea el concepto hijo
                if($save) {
                    unset($concept['Id']);
                    $concept['Descripcion'] = $payload['Descripcion'];
                    $concept['IDMoneda'] = $payload['IDMoneda'];
                    $concept['Observaciones'] = $payload['Observaciones'];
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
                    if($payload['Tipo'] == 'S') unset($concept['stock']);

                    $childConcepts[] = $payload['Tipo'] == 'P' ? $this->productService->store($concept, true)['id']:$this->conceptService->store($concept, true)['id'];
                } else {
                    if($payload['Tipo'] == 'P') $this->stockValidations($concept['stock']);
                }

        }
        
        return $childConcepts;
            
    }
    
    public function attributes($attributes, $concept, $save = false){

        $attributesSave = [];
        $attributesId = [];
        $attributesItemsId = [];
            
        foreach($attributes as $attribute){

            if (!$save) {
                $attributesId[] = $attribute['id'];
                $attributesItemsId[] = $attribute['item'];
            } else {
                $attribute['IDAtributo'] = $attribute['id'];
                $attribute['IDItemsAtributo'] = $attribute['item'];
                $attribute['IDConcepto'] = $concept;
                $atribute['FechaCreado'] = $this->parseTimestamp(date("Y-m-d H:i:s"));

                unset($attribute['id']);
                unset($attribute['item']);

                $attributesSave[] = Transactions::createSql(new ConceptsAttributes, $attribute)->IDConceptosAtributos;
            }

        }
         
        if(!$save) $this->attributesValidations($attributesId, $attributesItemsId);

        return $attributesSave;

    }
    
    public function conceptsValidations($payload){

        $skus[] = $payload['Codigo'];
        
        if ($payload['Variante']) {
            foreach($payload['Variante'] as $variante){
                $skus[] = $variante['Codigo'];
            }
        }
        
        if(\App\Models\Concept::whereIn('Codigo', $skus)->first()) $this->errors = [...$this->errors, 'SKU_DUPLICATED'];

        if(!\App\Models\Heading::where('IDRubro', $payload['IDRubro'])->whereNull('IDRubroPadre')->first()) $this->errors = [...$this->errors, 'HEADING_NOT_FOUND'];
        if(($concept['IDSubRubro'] ?? null) && !\App\Models\Heading::where('IDRubro', $payload['IDSubRubro'])->where('IDRubroPadre', $payload['IDRubro'])->first()) $this->errors = [...$this->errors, 'SUBHEADING_NOT_FOUND'];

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
    
    public function stockValidations($concept){
        $stock = $concept ?? [];

        if(count($stock) > 0)
            if(\App\Models\Inventario::where('IDUsuario', JWTAuth::id())->whereIn('IDInventario', collect($stock)->pluck('inventary'))->active()->count() != count($stock)) $this->errors = [...$this->errors, 'INVENTARY_NOT_FOUND'];
    }
    
    private function attributesValidations($attributesId, $attributesItemsId){

        $attributesIdUnique = array_unique($attributesId);
        $countAttributes = count($attributesIdUnique);
        $countAttributesItems = count($attributesItemsId);
        $modelAttributes = \App\Models\Attributes::whereIn('IDAtributo', $attributesIdUnique)->get();
        $modelAttributesItems = \App\Models\ItemsAttribute::whereIn('IDItemsAtributos', $attributesItemsId)->get();
   
        if($countAttributes > 3) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_MAX']; //Cantidad maxima de atributos que se pueden tener
        if($modelAttributes->count() != $countAttributes) $this->errors = [...$this->errors, 'ATTRIBUTE_NOT_EXISTS'];
        if($modelAttributesItems->count() != $countAttributesItems) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_NOT_EXISTS'];
        
        foreach($attributesIdUnique as $attrId){
            
            $searchAttributeId = $modelAttributesItems->where('IDAtributo', $attrId);
            $countAttributeLiked = $searchAttributeId->count();
            
            if($countAttributeLiked != array_count_values($attributesId)[$attrId]) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_UNLINKED'];
            if(array_search(0, $searchAttributeId->pluck('Activo')->toArray())) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_DISABLED'];
        }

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
        return $concept;
    }
}