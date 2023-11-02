<?php
namespace App\Http\Services;

use App\Models\Concept;
use App\Models\Heading;
use App\Models\Persona;
use App\Models\Currency;
use App\Models\ComboConcept;
use App\Models\PlanDeCuenta;
use App\Traits\ConceptTrait;
use App\Http\Services\Service;
use Illuminate\Support\Facades\DB;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ConceptsStockRepository;
Use App\Repositories\Redis\OpnRedis;

Class ComboService extends Service{
    
    use ConceptTrait;
    
    public function __construct(
        public ConceptService $conceptService,
        public ConceptStockService $conceptStock,
        public ConceptsRepository $repository,
        public ConceptsStockRepository $conceptsStockRepository,
        public OpnRedis $redis,
        ){    
    }

    public function store($payload){
            
        $comboItems = null;
        $payload = [...$payload, ...["Tipo" => "C"]];

        $errors = [];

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

        if(count($payload["comboItems"]) < 1) $errors = [...$errors, 'COMBO_ITEM_MIN'];
        if(count($payload["comboItems"]) == 1 && $payload["comboItems"][0]['quantity'] < 2) $errors = [...$errors, 'COMBO_ITEM_QUANTITY_MIN'];
        if(count($payload["comboItems"]) > 1) {
            foreach($payload["comboItems"] as $item) {
                if($item['quantity'] < 1) $errors = [...$errors, 'COMBO_ITEM_QUANTITY_MIN'];
            }
        }
        if(count($payload["comboItems"]) > 10) $errors = [...$errors, 'COMBO_ITEM_MAX'];

        $comboItems = $this->setComboValues($payload["comboItems"], $comboItems);
        $combo = Concept::whereIn('IDConcepto',collect($comboItems)->pluck('IDConceptoItem')->toArray())->get();

        if($combo->count() != collect($comboItems)->count()) $errors = [...$errors, 'COMBO_ITEM_NOT_EXIST'];
        if($combo->filter(fn($item) => $item->Tipo === "C")->count() > 0) $errors = [...$errors, 'COMBO_IN_COMBO'];

        foreach($combo as $item) {
            if($item->IDMoneda != $payload['IDMoneda']) $errors = [...$errors, 'DIFF_CURRENCY_COMBO_ITEMS'];
        }

        $this->checkErrors($errors);

        $this->conceptService->sanitize($payload);

        unset($payload["comboItems"]);
        unset($payload['stock']);

        $concept = Transactions::createSql(new Concept, $payload);

        $combos = $concept->combo()->createMany($comboItems);

        if($concept->PrecioAutomatico) {
            $withIva = JWTAuth::user()->UsaPrecioFinalConIVA; //precio unitario con el IVA incluído
            $internalCost = 0;
            $price = $combos->map(fn($item) => $item->item()->first()->PrecioUnitario * $item->Cantidad)->sum();

            if(!$combos->map(fn($item) => $item->item()->first()->CostoInterno)->contains(0))
                $internalCost = $combos->map(fn($item) => $item->item()->first()->CostoInterno * $item->Cantidad)->sum();

            $concept->CostoInterno = $internalCost;
            $concept->PrecioFinal = $this->conceptService->calculateService->roundWithMultiple($this->conceptService->calculateService->calculatePrice($price, $concept->Iva, null, $withIva));
            $concept->PrecioUnitario = round($price, $this->conceptService->calculateService->decimals);
            $concept->save();
        }

        $this->conceptService->store($concept);
        $this->conceptStock->createZeroStock($concept);
        $this->conceptStock->updateComboStock($concept->IDConcepto);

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

        $errors = [];

        if(!$conceptDb = $this->repository->getConceptWithRelations($id)) $errors = [...$errors, 'ENTITY_NOT_FOUND'];
        if($this->repository->duplicateCode($payload['Codigo'], $id)) $errors = [...$errors, 'SKU_DUPLICATED'];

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

        $reservoir = $this->conceptsStockRepository->getStockByConcept($id)->get('Reserva')->sum('Reserva');
        $comboItems = $this->setComboValues($payload["comboItems"], $comboItems);
        $comboItemsId = collect($comboItems)->map(fn($item) => $item["IDConceptoItem"]);

        $comboDb = $conceptDb->combo->map(fn($item) => [$item->IDConceptoItem, $item->Cantidad]);
        $comboDiff = $this->diffCombo($comboItems, $comboDb->toArray());
        $comboExists = Concept::whereIn('IDConcepto', $comboItemsId->toArray())->count();
        
        //
        if(count($payload["comboItems"]) < 1) $errors = [...$errors, 'COMBO_ITEM_MIN'];
        if(count($payload["comboItems"]) == 1 && $payload["comboItems"][0]['quantity'] < 2) $errors = [...$errors, 'COMBO_ITEM_QUANTITY_MIN'];
        if(count($payload["comboItems"]) > 1) {
            foreach($payload["comboItems"] as $item) {
                if($item['quantity'] < 1) $errors = [...$errors, 'COMBO_ITEM_QUANTITY_MIN'];
            }
        }
        if(count($payload["comboItems"]) > 10) $errors = [...$errors, 'COMBO_ITEM_MAX'];
        //

        if($comboExists != $comboItemsId->count()) [...$errors, 'COMBO_ITEM_NOT_EXIST'];
        if($reservoir > 0 && $comboDiff) $errors = [...$errors, 'CURRENT_RESERVATIONS_COMBO'];
        if($comboItemsId->contains($id)) $errors = [...$errors, 'PARENT_CONCEPT_ITEM'];
        if($conceptDb->Tipo == "P" && ComboConcept::where('IDConceptoItem', $id)->first()) $errors = [...$errors, 'PRODUCT_ON_COMBO'];
        if($conceptDb->combo()->get()->filter(fn($item) => $item->item()->first()?->Tipo === "C")->count() > 0) $errors = [...$errors, 'COMBO_IN_COMBO'];
        if($conceptDb->combo()->get()->map(fn($item) => $item->item()->first()?->IDMoneda)->unique()->count() > 1) $errors = [...$errors, 'DIFF_CURRENCY_COMBO'];
        
        /*foreach($combo as $item) {
            if($item->IDMoneda != $payload['IDMoneda']) $errors = [...$errors, 'DIFF_CURRENCY_COMBO_ITEMS'];
        }*/

        dd($comboExists);
        //
        /*
        if(count($payload["comboItems"]) < 1) $errors = [...$errors, 'COMBO_ITEM_MIN'];
        if(count($payload["comboItems"]) == 1 && $payload["comboItems"][0]['quantity'] < 2) $errors = [...$errors, 'COMBO_ITEM_QUANTITY_MIN'];
        if(count($payload["comboItems"]) > 1) {
            foreach($payload["comboItems"] as $item) {
                if($item['quantity'] < 1) $errors = [...$errors, 'COMBO_ITEM_QUANTITY_MIN'];
            }
        }
        if(count($payload["comboItems"]) > 10) $errors = [...$errors, 'COMBO_ITEM_MAX'];

        $comboItems = $this->setComboValues($payload["comboItems"], $comboItems);
        $combo = Concept::whereIn('IDConcepto',collect($comboItems)->pluck('IDConceptoItem')->toArray())->get();

        if($combo->count() != collect($comboItems)->count()) $errors = [...$errors, 'COMBO_ITEM_NOT_EXIST'];
        if($combo->filter(fn($item) => $item->Tipo === "C")->count() > 0) $errors = [...$errors, 'COMBO_IN_COMBO'];

        foreach($combo as $item) {
            if($item->IDMoneda != $payload['IDMoneda']) $errors = [...$errors, 'DIFF_CURRENCY_COMBO_ITEMS'];
        }
        */ 
        //

        $this->checkErrors($errors);

        if($payload["comboItems"] ?? null ) unset($payload["comboItems"]);

        $this->conceptService->sanitize($payload);

        //DB::transaction(function() use($payload,$comboItems, $id, $conceptDb){
            $conceptDb->combo()->upsert(collect($comboItems)->map(fn($item) => array_merge($item, ["IDConceptoCombo" => $id]))->toArray(), ["IDConceptoItem", "IDConceptoCombo"]);
            ComboConcept::where("IDConceptoCombo", $id)->whereNotIn("IDConceptoItem", collect($comboItems)->pluck('IDConceptoItem'))->delete();
            
            if($payload["PrecioAutomatico"]) {
                $combos = $conceptDb->combo()->get();
                $profitability = 0;
                $internalCost = 0;
                $price = $combos->map(fn($item) => $item->item()->first()->PrecioUnitario)->sum();
                if(!$combos->map(fn($item) => $item->item()->first()->Rentabilidad)->contains(0))
                    $profitability = $combos->map(fn($item) => $item->item()->first()->Rentabilidad)->sum();
                if(!$combos->map(fn($item) => $item->item()->first()->CostoInterno)->contains(0))
                    $internalCost = $combos->map(fn($item) => $item->item()->first()->CostoInterno)->sum();
                
                $payload["PrecioFinal"] = $this->conceptService->calculateService->roundWithMultiple($this->conceptService->calculateService->calculatePrice($price, $payload["Iva"], null, true));
                //$this->conceptService->calculateService->roundWithMultiple($this->conceptService->calculateService->calculatePrice($price, $concept->Iva, null, $withIva));
                $payload["Rentabilidad"] = $profitability;
                $payload["CostoInterno"] = $internalCost;
                $payload["PrecioUnitario"] = $price;

            }

            $this->conceptService->update($conceptDb, $payload, $id);
            $this->conceptStock->updateComboStock($conceptDb->IDConcepto);

        //});

        $this->redis->notifyChange($conceptDb->IDConcepto);
        return ["id" => $conceptDb->IDConcepto];
    }

    protected function setComboValues($combo, $items){
        foreach($combo as $comboItem){
            $items[] = ["IDConceptoItem" => $comboItem["item"], "Cantidad" => $comboItem["quantity"]];
        }
        
        return $items;
    }
    
}