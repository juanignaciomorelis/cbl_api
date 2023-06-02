<?php
namespace App\Http\Services;

use App\Enums\MoveType;
use App\Models\Concept;
use App\Models\Heading;
use App\Models\ComboConcept;
use App\Traits\ConceptTrait;
use App\Http\Services\Service;
use Illuminate\Support\Facades\DB;
use App\Http\Services\PriceService;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\ConceptPriceService;
use App\Http\Services\ConceptStockService;
use App\Http\Services\SubscriptionService;
use App\Repositories\Mssql\KardexRepository;
use App\Http\Services\PriceHistoricalService;
use App\Integrations\OpnIntegration;
use App\Models\PriceHistorical;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\PriceListRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\ConceptsStockRepository;
use App\Repositories\Mssql\PriceHistoricalRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;

class ConceptService extends Service{

    use ConceptTrait;

    public function __construct(
        public ConceptsRepository $repository,
        public InventariosRepository $inventories,
        public PriceListRepository $priceList,
        public PriceHistoricalRepository $priceHistorical,
        public ConceptStockService $conceptStock,
        public IntegrationPubConfigRepository $integrationPubConfig,
        public ConceptsStockRepository $conceptsStockRepository,
        public KardexRepository $kardex,
        public ConceptPriceService $conceptPrice,
        public SubscriptionService $subscription,
        public PriceService $price,
        public Concept $concept,
        ){}
        

    public function getConcepts($queryParams){
        $query = $this->repository->getConcepts($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit']??15);

        return $query->get();
    }
    
    public function deleteConcept($id){
        
        if(!$concept = $this->repository->getConceptToDelete($id)) throw new ContabiliumException('ENTITY_NOT_FOUND');
        $errors = [];
        
        if($concept->purchaseRetail->count() > 0) $errors = [...$errors, 'PURCHASE_RETAIL_COUNT'];
        if($concept->budgetDetail->count() > 0) $errors = [...$errors, 'BUDGET_DETAIL_COUNT'];
        if($concept->vouchersDetail->count() > 0) $errors = [...$errors, 'VOUCHERS_DETAIL_COUNT'];
        if($concept->saleOrderDetail->count() > 0) $errors = [...$errors, 'SALE_ORDER_DETAIL_COUNT'];
        if($concept->paymentsDetail->count() > 0) $errors = [...$errors, 'PAYMENTS_DETAIL_COUNT'];
        if($concept->combo->count() > 0) $errors = [...$errors, 'COMBO_COUNT'];
        if($concept->deliveryNoteDetail->count() > 0) $errors = [...$errors, 'DELIVERY_NOTE_DETAIL_COUNT'];
        if($concept->purchaseOrdersDetail->count() > 0) $errors = [...$errors, 'PURCHASE_ORDERS_DETAIL_COUNT'];

        if(count($errors) > 0) throw new ContabiliumException($errors);
        
        if (!$concept = Concept::find($id)) throw new ContabiliumException("ENTITY_NOT_FOUND");
        $this->repository->deleteConcept($concept);
    }
    

    public function getConcept($id){
        $concept = $this->repository->getConcept($id);
        if(!$concept) throw new ContabiliumException('ENTITY_NOT_FOUND');
        return $concept;
    }

    public function storeConcept($payload){
        
        $comboItems = null;
        $stock = $payload['stock'] ?? null;

        if(Concept::duplicateSku($payload['Codigo'])->first()) throw new ContabiliumException('SKU_DUPLICATED');
        if(!JWTAuth::user()->headings()->get()->contains(fn($item) => $item->IDRubro === $payload['IDRubro'])) throw new ContabiliumException('HEADING_NOT_FOUND');
        if(!JWTAuth::user()->monedas()->get()->contains(fn($item) => $item->IDMoneda === $payload['IDMoneda'])) throw new ContabiliumException('CURRENCY_NOT_FOUND');
        if(($payload['IDSubRubro'] ?? null) && Heading::where('IDRubroPadre',$payload['IDRubro'])->get()->contains(fn($item) => $item->IDRubro === $payload['IDSubRubro'])) throw new ContabiliumException('SUBHEADING_NOT_FOUND');

        if($payload['Tipo'] == "C"){
            $this->setComboValues($payload["comboItems"], $comboItems);
            $combo = Concept::whereIn('IDConcepto',collect($comboItems)->pluck('IDConceptoItem')->toArray())->get();
            if($combo->filter(fn($item) => $item->Tipo === "C")->count() > 0) throw new ContabiliumException('COMBO_IN_COMBO');
            if($combo->map(fn($item) => $item->IDMoneda)->unique()->count() > 1) throw new ContabiliumException('DIFF_CURRENCY_COMBO');
        }
        $this->transactionOn();
        
        $this->sanitize($payload);

        unset($payload["comboItems"]);
        unset($payload['stock']);
        
        $concept = Transactions::createSql($this->concept, $payload);    
        
        if($payload["Tipo"] === "C")
            $concept->combo()->createMany($comboItems);

        $this->priceList->insertConceptProcedure($concept->IDConcepto);

        Transactions::createSql(new PriceHistorical(), PriceHistoricalService::setPriceHistorical($concept));

        if($stock )
            $this->conceptStock->createStockConcepts($concept, $stock);
            
        if($concept->Estado != "A")  $this->integrationPubConfig->updateIntegrationByConcept($concept->IDConcepto);
        
        $this->commit();

        return ["id" => $concept->IDConcepto];
        
    }

    public function updateConcept($payload, $id){
        
        $comboItems = null;
        
        if(!$conceptDb = $this->repository->getConceptWithRelations($id)) throw new ContabiliumException('ENTITY_NOT_FOUND');
        if($this->repository->duplicateCode($payload['Codigo'], $id)) throw new ContabiliumException('SKU_DUPLICATED');
        if(!JWTAuth::user()->headings()->get()->contains(fn($item) => $item->IDRubro === $payload['IDRubro'])) throw new ContabiliumException('HEADING_NOT_FOUND');
        if(!JWTAuth::user()->monedas()->get()->contains(fn($item) => $item->IDMoneda === $payload['IDMoneda'])) throw new ContabiliumException('CURRENCY_NOT_FOUND');
        if(($payload['IDSubRubro'] ?? null) && Heading::where('IDRubroPadre',$payload['IDRubro'])->get()->contains(fn($item) => $item->IDRubro === $payload['IDSubRubro'])) throw new ContabiliumException('SUBHEADING_NOT_FOUND');

        if($payload['Tipo'] == "C"){
            $reservoir = $this->conceptsStockRepository->getStockByConcept($id)->get('Reserva')->sum('Reserva');
            $this->setComboValues($payload["comboItems"], $comboItems);
           
            $comboDb = $conceptDb->combo->map(fn($item) => [$item->IDConceptoItem, $item->Cantidad]); 
            $comboDiff = $this->diffCombo($comboItems, $comboDb->toArray());
              
            if($reservoir > 0 && $comboDiff) throw new ContabiliumException('CURRENT_RESERVATIONS_COMBO');
            if(collect($comboItems)->first(fn($item) => $item["IDConceptoItem"] == $id) > 0) throw new ContabiliumException('PARENT_CONCEPT_ITEM');
            if($conceptDb->Tipo == "P" && ComboConcept::where('IDConceptoItem', $id)->first()) throw new ContabiliumException('PRODUCT_ON_COMBO');
            if($conceptDb->combo()->get()->filter(fn($item) => $item->concept()->first()->Tipo === "C")->count() > 0) throw new ContabiliumException('COMBO_IN_COMBO');
            if($conceptDb->combo()->get()->map(fn($item) => $item->concept()->first()->IDMoneda)->unique()->count() > 1) throw new ContabiliumException('DIFF_CURRENCY_COMBO');
        }
        
        if($payload["comboItems"] ?? null ) unset($payload["comboItems"]);

        $this->sanitize($payload);
        
        foreach($payload as $key => $value){
            if($conceptDb->{$key} != $value) $conceptDb->{$key} = $value;
        }

        $this->transactionOn();
        
        if($updatePrice = $conceptDb->isDirty('CostoInterno', 'PrecioUnitario', 'Rentabilidad', 'PrecioFinal')){
            $conceptDb->FechaModificacionPrecio = date('Y-m-d H:i:s');
            Transactions::createSql(new PriceHistorical(), PriceHistoricalService::setPriceHistorical($conceptDb));
        }
        
        if($payload["Tipo"] === "C"){
            $conceptDb->combo()->upsert(collect($comboItems)->map(fn($item) => array_merge($item, ["IDConceptoCombo" => $id]))->toArray(), ["IDConceptoItem", "IDConceptoCombo"]);
            ComboConcept::where("IDConceptoCombo", $id)->whereNotIn("IDConceptoItem", collect($comboItems)->pluck('IDConceptoItem'))->delete();
        }

        if($payload["Tipo"] !== "C") ComboConcept::where("IDConceptoCombo", $id)->delete();
        
        if($payload["StockMinimo"]){
            $upsertStock = [
                "StockMinimo" => $payload["StockMinimo"], "IDConcepto" => $id
            ];

            $conceptDb->stock()->upsert([$upsertStock], ["IDConcepto"]);
        }

        $this->kardex->saveKardex(
            concept: $conceptDb,
            moveType: MoveType::ACT->value
        );
        
        $this->kardex->reprocessPPP($conceptDb->IDConcepto);
        
        if($updatePrice){
            $this->conceptPrice->updateConcept($conceptDb->IDConcepto);
            if($conceptDb->Tipo != "C"){
                $combos = ComboConcept::with("concept")
                    ->where("IDConceptoItem", $conceptDb->IDConcepto)
                    ->whereHas("concept", fn($q) => $q->where("Estado", "A"))
                    ->select('IDConceptoCombo')
                    ->distinct()
                    ->get();
                    
                $this->updateComboInternalCost($combos);
                $combos->each(fn($combo) => $this->conceptPrice->updateConcept($combo->IDConceptoCombo));
            }
            //REFACTOR (INJECTION NEEDED)
            (new OpnIntegration(MoveType::ACT->value))->queueIntegrationSimple($id, true);
        }

        if($conceptDb->Estado != "A")  $this->integrationPubConfig->updateIntegrationByConcept($conceptDb->IDConcepto);

        $this->subscription->recalculateSubscription($conceptDb->IDConcepto, $conceptDb->PrecioUnitario);

        $conceptDb->save();
        $this->commit();
        return ["id" => $conceptDb->IDConcepto];
    }

    public function updateComboInternalCost($concepts)
    {
        if ($concepts->count() > 0){
            $concepts = implode(',', $concepts->toArray());
            if ($rounding = JWTAuth::user()->rounding()->first()){
                DB::statement("exec ActualizarPreciosCombosMasivoConRedondeo ?,?,?", [JWTAuth::id(), $concepts, $rounding]);
                return;    
            }

            DB::statement("exec ActualizarPreciosCombosMasivo ?,?", [JWTAuth::id(), $concepts]);
        }    
    }

    protected function sanitize(&$payload){
        $finalPriceIVA = JWTAuth::user()->UsaPrecioFinalConIVA;
        $payload["PrecioAutomatico"] = ($payload["PrecioAutomatico"] ?? null && $payload["Tipo"] === "C") ? true : false;
        $payload["MostrarDetallado"] = ($payload["MostrarDetallado"] ?? null && $payload["Tipo"] === "C")  ? true : false;
        $payload["Visible"] = ($payload["Visible"] ?? null)  ? true : false;
        $payload["CostoInterno"] = $payload["CostoInterno"] ?? 0;
        $payload["PrecioFinal"] = $finalPriceIVA ? $payload["PrecioUnitario"] : $this->price->finalPrice($payload["PrecioUnitario"], $payload["Iva"], true);
        $payload["PrecioUnitario"] = $finalPriceIVA ? $this->price->finalPrice($payload["PrecioUnitario"], $payload["Iva"]) : $payload["PrecioUnitario"];
        $payload["Rentabilidad"] = $payload["Rentabilidad"] ?? 0; 
        $payload["Nombre"] = strtoupper($payload["Nombre"]);
        $payload["Codigo"] = strtoupper($payload["Codigo"]);
        $payload["IDUsuario"] = JWTAuth::id();
        $payload["IDPlanDeCuentaVentas"] = $payload["IDPlanDeCuentaVentas"] ??  null;
        $payload["IDPlanDeCuentaCompras"] = $payload["IDPlanDeCuentaCompras"] ??  null;
        $payload["IDPlanDeCuentaMercaderia"] = $payload["IDPlanDeCuentaMercaderia"] ??  null;
        $payload["FechaModificacionPrecio"] = date("Y-m-d H:i:s");
        $payload["Stock"] = 0;
        $payload["Observaciones"] = $payload["Observaciones"] ?? '';
        $payload["CodigoBarras"] = $payload["CodigoBarras"] ?? '';
        $payload["ConDespacho"] = $payload["ConDespacho"] ?? false;
        $payload["StockMinimo"] = $payload["StockMinimo"] ?? 0;
        $payload["AplicaRG5329"] = $payload["AplicaRG5329"] ?? false;

        if(JWTAuth::country() !== 'ar')
            unset($payload["AplicaRG5329"]);
    }

    protected function setComboValues($combo, &$items){
        foreach($combo as $comboItem){
            $items[] = ["IDConceptoItem" => $comboItem["item"], "Cantidad" => $comboItem["quantity"]];
        }
    }
}