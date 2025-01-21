<?php

namespace App\Http\Services;

use App\Models\Concept;
use App\Models\Heading;
use App\Models\Persona;
use App\Models\Product;
use App\Models\Currency;
use App\Models\Inventario;
use App\Models\ComboConcept;
use App\Models\PlanDeCuenta;
use App\Models\Rate;
use App\Traits\ConceptTrait;
use Illuminate\Support\Facades\DB;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ProductRepository;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ConceptsStockRepository;
use App\Repositories\Redis\OpnRedis;

class ProductService extends Service
{

    private $userId;
    private $dbCountry;

    public function __construct(
        public ConceptService $conceptService,
        public ConceptStockService $conceptStock,
        public ConceptsRepository $repository,
        public ConceptsStockRepository $conceptsStockRepository,
        public OpnRedis $redis,
        $userId = null, $dbCountry = null,
        ) {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    use ConceptTrait;
    
    public function store($payload, $isVariant = false, $isJob = false){
        $limitation = new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country());
        if (JWTAuth::hasLimitations() && !$limitation->getLimitationUsages('skus') && $payload['Estado'] == 'A') {
            if ($isJob) return  new ContabiliumException(['LIMITATIONS_MAX_USAGE']);
            else throw new ContabiliumException('LIMITATIONS_MAX_USAGE');
        }
            
        $stock = $payload['stock'] ?? [];
        unset($payload['stock']);
        if(!isset($payload['Tipo'])) $payload = [...$payload, ...["Tipo" => "P"]];
        $errors = [];

        if (!$isVariant) {
            if(Concept::duplicateSku($payload['Codigo'])->first()) $errors = [...$errors, 'SKU_DUPLICATED'];
            if(!Heading::where('IDRubro', $payload['IDRubro'])->whereNull('IDRubroPadre')->first()) $errors = [...$errors, 'HEADING_NOT_FOUND'];
            if(($payload['IDSubRubro'] ?? null) && !Heading::where('IDRubro', $payload['IDSubRubro'])->where('IDRubroPadre', $payload['IDRubro'])->first()) $errors = [...$errors, 'SUBHEADING_NOT_FOUND'];

            if (!Currency::where('IDMoneda', $payload['IDMoneda'])->first())
                $errors = [...$errors, 'CURRENCY_NOT_FOUND'];
            else
                if(!Currency::where('IDMoneda', $payload['IDMoneda'])->first()->Activa) $errors = [...$errors, 'CURRENCY_NOT_ACTIVATE'];

            if(($payload['IDPersona'] ?? null) && !Persona::where('IDPersona', $payload['IDPersona'])->user()->first()) $errors = [...$errors, 'PROVIDER_NOT_FOUND'];

            if(JWTAuth::user()->UsaPlanCorporativo){
                if(($payload['IDPlanDeCuentaCompras'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaCompras'])->first()) $errors = [...$errors, 'PURCHASE_PLAN_NOT_FOUND'];
                if(($payload['IDPlanDeCuentaVentas'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaVentas'])->first()) $errors = [...$errors, 'SALE_PLAN_NOT_FOUND'];
                if(($payload['IDPlanDeCuentaMercaderia'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaMercaderia'])->first()) $errors = [...$errors, 'MERCHANDISE_PLAN_NOT_FOUND'];
            }

            if(count($stock) > 0)
                if(Inventario::where('IDUsuario', JWTAuth::id())->whereIn('IDInventario', collect($stock)->pluck('inventary'))->active()->count() != count($stock)) $errors = [...$errors, 'INVENTARY_NOT_FOUND'];
            
            if($payload['IDTasaIva'] && !Rate::where('IDTasaIva', $payload['IDTasaIva'])->first()) $errors = [...$errors, 'CONCEPT_RATE_ERROR'];
        }
 
        if($isJob && !empty($errors))
            return $this->checkErrors($errors, $isJob);
        else
            $this->checkErrors($errors);
        
        $this->conceptService->sanitize($payload);
            
        $concept = Transactions::createSql(new Concept, $payload);
            
        $this->conceptService->store($concept);

        $this->conceptStock->createZeroStock($concept);
        if(count($stock) > 0)
            $this->conceptStock->createStockConcepts($concept, $stock);

        if ($payload['Estado'] == 'A') $limitation->addLimitationUsage('skus', JWTAuth::plan());
        return ["id" => $concept->IDConcepto];
    }

    public function index($queryParams){
        $this->defaultLimit($queryParams['limit'] ?? null);
        $query = $this->repository->getProducts($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
    }

    public function update($payload, $id, $isVariant = false, $isJob = false){
        unset($payload['stock']);
        if(!isset($payload['Tipo'])) $payload = [...$payload, ...["Tipo" => "P"]];
        $errors = [];

        if (!$isVariant) {
            if(!$conceptDb = $this->repository->getConceptWithRelations($id))  $errors = [...$errors, 'ENTITY_NOT_FOUND'];
            if($this->repository->duplicateCode($payload['Codigo'], $id))  $errors = [...$errors, 'SKU_DUPLICATED'];
            
            //Validacion de Tipo para importacion masiva
            if($payload['Tipo'] != $conceptDb->Tipo) $errors = [...$errors, 'TYPE_NOT_MATCH'];
            
            if(!Heading::where('IDRubro', $payload['IDRubro'])->whereNull('IDRubroPadre')->first()) $errors = [...$errors, 'HEADING_NOT_FOUND'];
            if(($payload['IDSubRubro'] ?? null) && !Heading::where('IDRubro', $payload['IDSubRubro'])->where('IDRubroPadre', $payload['IDRubro'])->first()) $errors = [...$errors, 'SUBHEADING_NOT_FOUND'];

            //Validacion de moneda para importacion masiva
            if($payload['IDMoneda'] != $conceptDb->IDMoneda) $errors = [...$errors, 'CURRENCY_NOT_MATCH'];
            
            if (!Currency::where('IDMoneda', $payload['IDMoneda'])->first())
                $errors = [...$errors, 'CURRENCY_NOT_FOUND'];
            else
                if(!Currency::where('IDMoneda', $payload['IDMoneda'])->first()->Activa) $errors = [...$errors, 'CURRENCY_NOT_ACTIVATE'];

            if(($payload['IDPersona'] ?? null) && !Persona::where('IDPersona', $payload['IDPersona'])->user()->first()) $errors = [...$errors, 'PROVIDER_NOT_FOUND'];

            if(JWTAuth::user()->UsaPlanCorporativo){
                if(($payload['IDPlanDeCuentaCompras'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaCompras'])->first()) $errors = [...$errors, 'PURCHASE_PLAN_NOT_FOUND'];
                if(($payload['IDPlanDeCuentaVentas'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaVentas'])->first()) $errors = [...$errors, 'SALE_PLAN_NOT_FOUND'];
                if(($payload['IDPlanDeCuentaMercaderia'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaMercaderia'])->first()) $errors = [...$errors, 'MERCHANDISE_PLAN_NOT_FOUND'];
            }
            
            if($payload['IDTasaIva'] && !Rate::where('IDTasaIva', $payload['IDTasaIva'])->first()) $errors = [...$errors, 'CONCEPT_RATE_ERROR'];

            //Validacion de limitaciones
            if (JWTAuth::hasLimitations()) {
                $limitations = (new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country()))->getLimitationUsages('skus');
                if (!$limitations && $payload['Estado'] == 'A' && $conceptDb->Estado != 'A') $errors = [...$errors, 'LIMITATIONS_MAX_USAGE'];
            }

        } else {
            $conceptDb = $this->repository->getConceptWithRelations($id);
        }

        //Condicional que aplica para importacion masiva
        if($isJob && !empty($errors))
            return $this->checkErrors($errors, $isJob);
        else
            $this->checkErrors($errors);

        $this->conceptService->sanitize($payload);

        ComboConcept::where("IDConceptoCombo", $id)->delete();
        
        $this->conceptService->update($conceptDb, $payload, $id);

        $this->redis->notifyChange($conceptDb->IDConcepto);
        return ["id" => $conceptDb->IDConcepto];

    }

    protected function setComboValues($combo, &$items){
        foreach($combo as $comboItem){
            $items[] = ["IDConceptoItem" => $comboItem["item"], "Cantidad" => $comboItem["quantity"]];
        }
    }
}