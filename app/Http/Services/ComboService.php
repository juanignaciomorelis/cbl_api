<?php
namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Models\Concept;
use App\Models\Heading;
use App\Models\Persona;
use App\Models\Currency;
use App\Models\ComboConcept;
use App\Models\PlanDeCuenta;
use App\Models\Rate;
use App\Traits\ConceptTrait;
use App\Http\Services\Service;
use Illuminate\Support\Facades\DB;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ConceptsStockRepository;
Use App\Repositories\Redis\OpnRedis;

Class ComboService extends Service{
    
    use ConceptTrait;
    
    private $errors;
    
    public function __construct(
            public ConceptService $conceptService,
            public ConceptStockService $conceptStock,
            public ConceptsRepository $repository,
            public ConceptsStockRepository $conceptsStockRepository,
            public OpnRedis $redis,
            ){
        $this->errors = [];
    }
    
    //TODO: Generar un SOLO metodo para que haga las validaciones de STORE y UPDATE
    
    public function store($payload){
        $limitation = new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country());
        if (!$limitation->getLimitationUsages('skus') && $payload['Estado'] == 'A') throw new ContabiliumException('LIMITATIONS_MAX_USAGE');
  
        $comboItems = null;
        $payload = [...$payload, ...["Tipo" => "C"]];
        
        if(Concept::duplicateSku($payload['Codigo'])->first()) $this->errors = [...$this->errors, 'SKU_DUPLICATED'];

        $this->validations($payload);

        $comboItems = $this->setComboValues($payload["comboItems"], $comboItems);
        $combo = Concept::whereIn('IDConcepto',collect($comboItems)->pluck('IDConceptoItem')->toArray())->get();

        if($combo->count() != collect($comboItems)->count()) $this->errors = [...$this->errors, 'COMBO_ITEM_NOT_EXIST'];
        if($combo->filter(fn($item) => $item->Tipo === "C")->count() > 0) $this->errors = [...$this->errors, 'COMBO_IN_COMBO'];
        if($combo->filter(fn($item) => $item->Estado === "I")->count() > 0) $this->errors = [...$this->errors, 'COMBO_ITEM_NOT_ACTIVATE'];

        foreach($combo as $item) {
            if($item->IDMoneda != $payload['IDMoneda']) $this->errors = [...$this->errors, 'DIFF_CURRENCY_COMBO_ITEMS'];
        }
        
        if($payload['IDTasaIva'] && !Rate::where('IDTasaIva', $payload['IDTasaIva'])->first()) $errors = [...$errors, 'CONCEPT_RATE_ERROR'];

        $this->checkErrors($this->errors);

        $this->conceptService->sanitize($payload);

        unset($payload["comboItems"]);
        unset($payload['stock']);

        $concept = Transactions::createSql(new Concept, $payload);

        $combos = $concept->combo()->createMany($comboItems);

        if($concept->PrecioAutomatico) {
            $internalCost = 0;
            $price = $combos->map(fn($item) => $item->item()->first()->PrecioUnitario * $item->Cantidad)->sum();

            if(!$combos->map(fn($item) => $item->item()->first()->CostoInterno)->contains(0))
                $internalCost = $combos->map(fn($item) => $item->item()->first()->CostoInterno * $item->Cantidad)->sum();

            $concept->CostoInterno = $internalCost;
            $concept->PrecioFinal = $this->conceptService->calculateService->roundWithMultiple($this->conceptService->calculateService->calculatePrice($price, $concept->Iva, null, true));
            $concept->PrecioUnitario = round($price, $this->conceptService->calculateService->decimals);
            $concept->save();
        }

        $this->conceptService->store($concept);
        $this->conceptStock->createZeroStock($concept);
        $this->conceptStock->updateComboStock($concept->IDConcepto);

        if ($payload['Estado'] == 'A') $limitation->addLimitationUsage('skus', JWTAuth::plan());
        return ["id" => $concept->IDConcepto];

    }

    public function index($queryParams){
        $this->defaultLimit($queryParams['limit'] ?? null);
        $query = $this->repository->getCombos($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
    }

    public function update($payload, $id){
        $comboItems = null;
        $payload = [...$payload, ...["Tipo" => "C"]];

        if(!$conceptDb = $this->repository->getConceptWithRelations($id)) $this->errors = [...$this->errors, 'ENTITY_NOT_FOUND'];
        if($this->repository->duplicateCode($payload['Codigo'], $id)) $this->errors = [...$this->errors, 'SKU_DUPLICATED'];

        $this->validations($payload);

        $reservoir = $this->conceptsStockRepository->getStockByConcept($id)->get('Reserva')->sum('Reserva');
        $comboItems = $this->setComboValues($payload["comboItems"], $comboItems);
        $comboItemsId = collect($comboItems)->map(fn($item) => $item["IDConceptoItem"]);

        $comboDb = $conceptDb->combo->map(fn($item) => [$item->IDConceptoItem, $item->Cantidad]);
        $comboDiff = $this->diffCombo($comboItems, $comboDb->toArray());
        $combo = Concept::whereIn('IDConcepto',collect($comboItems)->pluck('IDConceptoItem')->toArray())->get();

        if($combo->count() != $comboItemsId->count()) [...$this->errors, 'COMBO_ITEM_NOT_EXIST'];
        if($reservoir > 0 && $comboDiff) $this->errors = [...$this->errors, 'CURRENT_RESERVATIONS_COMBO'];
        if($comboItemsId->contains($id)) $this->errors = [...$this->errors, 'PARENT_CONCEPT_ITEM'];
        if($conceptDb->Tipo == "P" && ComboConcept::where('IDConceptoItem', $id)->first()) $this->errors = [...$this->errors, 'PRODUCT_ON_COMBO'];
        if($conceptDb->combo()->get()->filter(fn($item) => $item->item()->first()?->Tipo === "C")->count() > 0) $this->errors = [...$this->errors, 'COMBO_IN_COMBO'];

        foreach($combo as $item) {
            if($item->IDMoneda != $payload['IDMoneda']) $this->errors = [...$this->errors, 'DIFF_CURRENCY_COMBO_ITEMS'];
        }

        if($payload['IDTasaIva'] && !Rate::where('IDTasaIva', $payload['IDTasaIva'])->first()) $errors = [...$errors, 'CONCEPT_RATE_ERROR'];

        $this->checkErrors($this->errors);

        if($payload["comboItems"] ?? null ) unset($payload["comboItems"]);

        $this->conceptService->sanitize($payload);

        $conceptDb->combo()->upsert(collect($comboItems)->map(fn($item) => array_merge($item, ["IDConceptoCombo" => $id]))->toArray(), ["IDConceptoItem", "IDConceptoCombo"]);
        ComboConcept::where("IDConceptoCombo", $id)->whereNotIn("IDConceptoItem", collect($comboItems)->pluck('IDConceptoItem'))->delete();
            
        if($payload["PrecioAutomatico"]) {
            $combos = $conceptDb->combo()->get();
            $profitability = 0;
            $internalCost = 0;
            $price = $combos->map(fn($item) => $item->item()->first()->PrecioUnitario * $item->Cantidad)->sum();

            if(!$combos->map(fn($item) => $item->item()->first()->CostoInterno)->contains(0))
                $internalCost = $combos->map(fn($item) => $item->item()->first()->CostoInterno * $item->Cantidad)->sum();
                
                $payload["PrecioFinal"] = $this->conceptService->calculateService->roundWithMultiple($this->conceptService->calculateService->calculatePrice($price, $payload["Iva"], null, true));
                $payload["Rentabilidad"] = $profitability;
                $payload["CostoInterno"] = $internalCost;
                $payload["PrecioUnitario"] = round($price, $this->conceptService->calculateService->decimals);
        }

        $this->conceptService->update($conceptDb, $payload, $id);
        $this->conceptStock->updateComboStock($conceptDb->IDConcepto);
        $this->redis->notifyChange($conceptDb->IDConcepto);

        return ["id" => $conceptDb->IDConcepto];

    }

    private function validations($payload) {
        
        if(!Heading::where('IDRubro', $payload['IDRubro'])->whereNull('IDRubroPadre')->first()) $this->errors = [...$this->errors, 'HEADING_NOT_FOUND'];
        if(($payload['IDSubRubro'] ?? null) && !Heading::where('IDRubro', $payload['IDSubRubro'])->where('IDRubroPadre', $payload['IDRubro'])->first()) $this->errors = [...$this->errors, 'SUBHEADING_NOT_FOUND'];

        if (!Currency::where('IDMoneda', $payload['IDMoneda'])->first())
            $this->errors = [...$this->errors, 'CURRENCY_NOT_FOUND'];
        else
            if(!Currency::where('IDMoneda', $payload['IDMoneda'])->first()->Activa) $this->errors = [...$this->errors, 'CURRENCY_NOT_ACTIVATE'];

        if(($payload['IDPersona'] ?? null) && !Persona::where('IDPersona', $payload['IDPersona'])->user()->first()) $this->errors = [...$this->errors, 'PROVIDER_NOT_FOUND'];
        
        if(JWTAuth::user()->UsaPlanCorporativo){
            if(($payload['IDPlanDeCuentaCompras'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaCompras'])->first()) $this->errors = [...$this->errors, 'PURCHASE_PLAN_NOT_FOUND'];
            if(($payload['IDPlanDeCuentaVentas'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaVentas'])->first()) $this->errors = [...$this->errors, 'SALE_PLAN_NOT_FOUND'];
            if(($payload['IDPlanDeCuentaMercaderia'] ?? null) && !PlanDeCuenta::where('IDPlanDeCuenta', $payload['IDPlanDeCuentaMercaderia'])->first()) $this->errors = [...$this->errors, 'MERCHANDISE_PLAN_NOT_FOUND'];
        }

        if(count($payload["comboItems"]) < config('concepts.combo.item.min')) $this->errors = [...$this->errors, 'COMBO_ITEM_MIN'];
        if(count($payload["comboItems"]) == config('concepts.combo.item.min') && $payload["comboItems"][0]['quantity'] < config('concepts.combo.item.quantity_combo_min')) $this->errors = [...$this->errors, 'COMBO_ITEM_QUANTITY_MIN'];
        if(count($payload["comboItems"]) > config('concepts.combo.item.min')) {
            foreach($payload["comboItems"] as $item) {
                if($item['quantity'] < config('concepts.combo.item.quantity_min')) $this->errors = [...$this->errors, 'COMBO_ITEM_QUANTITY_MIN'];
                if($item['quantity'] > config('concepts.combo.item.quantity_max')) $this->errors = [...$this->errors, 'COMBO_ITEM_QUANTITY_MAX'];
            }
        }
        if(count($payload["comboItems"]) > config('concepts.combo.item.max')) $this->errors = [...$this->errors, 'COMBO_ITEM_MAX'];

    }
    
    protected function setComboValues($combo, $items){
        foreach($combo as $comboItem){
            $items[] = ["IDConceptoItem" => $comboItem["item"], "Cantidad" => (float)$comboItem["quantity"]];
        }
        
        return $items;
    }

}