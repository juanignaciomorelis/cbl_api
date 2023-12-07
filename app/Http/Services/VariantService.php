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
            public AttributesRepository $repositoryAttributes,
            public ItemsAttributesRepository $repositoryItemsAttributes,
            public VariantRepository $repositoryVariant,
            ){
        $this->errors = [];
    }
    
    public function store($payload){
        
        try{

            $attributes = $payload['Atributo'];
            $variants = $payload['Variante'];

            unset($payload['Atributo']);
            unset($payload['Variante']);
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

            //Create
            $type = $payload['Tipo'];
            
            if($payload['Tipo'] == 'P') $payload['Tipo'] = config('concepts.variant.step.productType');
            if($payload['Tipo'] == 'S') $payload['Tipo'] = config('concepts.variant.step.serviceType');

            $parentConcept = $type == 'P' ? $this->productService->store($payload)['id']:$this->conceptService->store($payload)['id']; #Concepto Padre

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

                unset($concept['Id']);
                $concept['Descripcion'] = $payload['Descripcion'];
                $concept['IDMoneda'] = $payload['IDMoneda'];
                $concept['PrecioUnitario'] = $payload['PrecioUnitario'];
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

                if($save)
                    $childConcepts[] = $payload['Tipo'] == 'P' ? $this->productService->store($concept)['id']:$this->conceptService->store($concept)['id'];
                else
                    $this->conceptsValidations($concept);

        }
        
        return $childConcepts;
            
    }
    
    public function attributes($attributes, $concept, $save = false){

        $attributesSave = [];
        $attributesKey = [];
        $attributesKeyItems = [];
        $attributesTotalItems = [];

        foreach($attributes as $attribute){

            $attribute['IDConcepto'] = $concept;
            $attribute['IDAtributo'] = $attribute['id'];
            $attribute['IDItemsAtributo'] = $attribute['item'];
            $atribute['FechaCreado'] = $this->parseTimestamp(date("Y-m-d H:i:s"));

            $attributesKey[] = $attribute['id'];
     
            unset($attribute['id']);
            unset($attribute['item']);

            if($save)
                $attributesSave[] = Transactions::createSql(new ConceptsAttributes, $attribute)->IDConceptosAtributos;
            else
                $this->attributesValidations($attribute);

        }

        if (!$save) {
            if(count(array_unique($attributesKey)) > 3) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_MAX'];
        }

        return $attributesSave;

    }
    
    public function conceptsValidations($concept){

        if(\App\Models\Concept::duplicateSku($concept['Codigo'])->first()) $this->errors = [...$this->errors, 'SKU_DUPLICATED'];
        if(!\App\Models\Heading::where('IDRubro', $concept['IDRubro'])->whereNull('IDRubroPadre')->first()) $this->errors = [...$this->errors, 'HEADING_NOT_FOUND'];
        if(($concept['IDSubRubro'] ?? null) && !\App\Models\Heading::where('IDRubro', $concept['IDSubRubro'])->where('IDRubroPadre', $concept['IDRubro'])->first()) $this->errors = [...$this->errors, 'SUBHEADING_NOT_FOUND'];

        if (!\App\Models\Currency::where('IDMoneda', $concept['IDMoneda'])->first())
            $this->errors = [...$this->errors, 'CURRENCY_NOT_FOUND'];
        else
            if(!\App\Models\Currency::where('IDMoneda', $concept['IDMoneda'])->first()->Activa) $this->errors = [...$this->errors, 'CURRENCY_NOT_ACTIVATE'];

        if(($concept['IDPersona'] ?? null) && !\App\Models\Persona::where('IDPersona', $concept['IDPersona'])->user()->first()) $this->errors = [...$this->errors, 'PROVIDER_NOT_FOUND'];

        if(JWTAuth::user()->UsaPlanCorporativo){
            if(($concept['IDPlanDeCuentaCompras'] ?? null) && !\App\Models\PlanDeCuenta::where('IDPlanDeCuenta', $concept['IDPlanDeCuentaCompras'])->first()) $this->errors = [...$this->errors, 'PURCHASE_PLAN_NOT_FOUND'];
            if(($concept['IDPlanDeCuentaVentas'] ?? null) && !\App\Models\PlanDeCuenta::where('IDPlanDeCuenta', $concept['IDPlanDeCuentaVentas'])->first()) $this->errors = [...$this->errors, 'SALE_PLAN_NOT_FOUND'];
            if(($concept['IDPlanDeCuentaMercaderia'] ?? null) && !\App\Models\PlanDeCuenta::where('IDPlanDeCuenta', $concept['IDPlanDeCuentaMercaderia'])->first()) $this->errors = [...$this->errors, 'MERCHANDISE_PLAN_NOT_FOUND'];
        }

        $stock = $concept['stock'] ?? [];
        if(count($stock) > 0)
            if(\App\Models\Inventario::where('IDUsuario', JWTAuth::id())->whereIn('IDInventario', collect($stock)->pluck('inventary'))->active()->count() != count($stock)) $this->errors = [...$this->errors, 'INVENTARY_NOT_FOUND'];

    }
    
    private function attributesValidations($attribute){

        $this->repositoryAttributes->getByIdWhitItems($attribute['IDAtributo']) ?? $this->errors = [...$this->errors, 'ATTRIBUTE_NOT_EXISTS'];
        $this->repositoryItemsAttributes->getById($attribute['IDItemsAtributo']) ?? $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_NOT_EXISTS'];

        $itemAttribute = $this->repositoryItemsAttributes->getById($attribute['IDItemsAtributo']);

        if ($itemAttribute) {
            if($attribute['IDAtributo'] != (int)$itemAttribute['IDAtributo']) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_UNLINKED'];
            if($itemAttribute['Activo'] == 0) $this->errors = [...$this->errors, 'ATTRIBUTE_ITEM_DISABLED'];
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