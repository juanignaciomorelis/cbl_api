<?php

namespace App\Http\Services;

use App\Enums\MoveType;
use App\Models\Concept;
use App\Models\ComboConcept;
use App\Traits\ConceptTrait;
use App\Http\Services\Service;
use Illuminate\Support\Facades\DB;
use App\Http\Services\PriceService;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\ConceptPriceService;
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

class ConceptService extends Service
{

    use ConceptTrait;

    public function __construct(
        public ConceptsRepository $repository,
        public InventariosRepository $inventories,
        public PriceListRepository $priceList,
        public PriceHistoricalRepository $priceHistorical,
        public IntegrationPubConfigRepository $integrationPubConfig,
        public ConceptsStockRepository $conceptsStockRepository,
        public KardexRepository $kardex,
        public ConceptPriceService $conceptPrice,
        public SubscriptionService $subscription,
        public PriceService $price,
        public Concept $concept,
        ){}
        

    public function filter($queryParams)
    {
        $this->defaultLimit($queryParams['limit'] ?? null);
        $query = $this->repository->getConcepts($queryParams);

        if ($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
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
        
        $this->repository->deleteConcept($concept);
    }

    public function getConcept($id)
    {
        $concept = $this->repository->getConcept($id);
        if (!$concept) throw new ContabiliumException('ENTITY_NOT_FOUND');
        return $concept;
    }

    public function store($concept)
    {
        $this->priceList->insertConceptProcedure($concept->IDConcepto);
        
        Transactions::createSql(new PriceHistorical(), PriceHistoricalService::setPriceHistorical($concept));

        if ($concept->Estado != "A")  $this->integrationPubConfig->updateIntegrationByConcept($concept->IDConcepto);
    }

    public function update($conceptDb, $payload, $id)
    {

        foreach ($payload as $key => $value) {
            if ($conceptDb->{$key} != $value) $conceptDb->{$key} = $value;
        }

        if ($updatePrice = $conceptDb->isDirty('CostoInterno', 'PrecioUnitario', 'Rentabilidad', 'PrecioFinal')) {
            $conceptDb->FechaModificacionPrecio = $this->parseTimestamp(date('Y-m-d H:i:s'));
            Transactions::createSql(new PriceHistorical(), PriceHistoricalService::setPriceHistorical($conceptDb));
        }

        if ($conceptDb->isDirty('StockMinimo')) {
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

        if ($updatePrice) {
            $this->conceptPrice->updateConcept($conceptDb->IDConcepto);
            if ($conceptDb->Tipo != "C") {
                $combos = ComboConcept::with("concept")
                    ->where("IDConceptoItem", $conceptDb->IDConcepto)
                    ->whereHas("concept", fn ($q) => $q->where("Estado", "A"))
                    ->select('IDConceptoCombo')
                    ->distinct()
                    ->get();

                $this->updateComboInternalCost($combos);
                $combos->each(fn ($combo) => $this->conceptPrice->updateConcept($combo->IDConceptoCombo));
            }
            //REFACTOR (INJECTION NEEDED)
            
            (new OpnIntegration(MoveType::ACT->value))->queueIntegrationSimple($id, $payload["Tipo"] === "C" ? true : false);
        }

        if ($conceptDb->Estado != "A")  $this->integrationPubConfig->updateIntegrationByConcept($conceptDb->IDConcepto);

        $this->subscription->recalculateSubscription($conceptDb->IDConcepto, $conceptDb->PrecioUnitario);
        //unset($conceptDb->stock);

        $conceptDb->save();
    }

    public function updateComboInternalCost($concepts)
    {
        if ($concepts->count() > 0) {

            $IDConceptoCombo = [];
            
            foreach($concepts as $value) {
                $IDConceptoCombo[] = $value->IDConceptoCombo;
            }

            $ids = implode(',', $IDConceptoCombo);

            if ($rounding = JWTAuth::user()->rounding()->first()?->Numero) {
                DB::statement("exec ActualizarPreciosCombosMasivoConRedondeo ?,?,?", [JWTAuth::id(), $ids, $rounding]);
                return;
            }

            DB::statement("exec ActualizarPreciosCombosMasivo ?,?", [JWTAuth::id(), $ids]);
        }
    }

    public function sanitize(&$payload)
    {
        $finalPriceIVA = JWTAuth::user()->UsaPrecioFinalConIVA; //precio unitario con el IVA incluído
        $payload["PrecioAutomatico"] = ($payload["PrecioAutomatico"] ?? null && $payload["Tipo"] === "C") ? true : false;
        $payload["MostrarDetallado"] = ($payload["MostrarDetallado"] ?? null && $payload["Tipo"] === "C")  ? true : false;
        $payload["Visible"] = $payload["Visible"] ?? true; 
        $payload["CostoInterno"] = $payload["CostoInterno"] ?? 0;
        $payload["Rentabilidad"] = $payload["Rentabilidad"] ?? 0;

        if($payload["Tipo"] == "C" && ($payload["PrecioAutomatico"] ?? null)){
            $payload["PrecioFinal"] = 0;
            $payload["PrecioUnitario"] = 0;
        }

        if (!($payload["PrecioAutomatico"] ?? null) && $payload["Rentabilidad"] > 0){
            $payload["PrecioUnitario"] = $this->price->profitability($payload["CostoInterno"], $payload["Rentabilidad"], $payload["Iva"], $finalPriceIVA);
        }
        
        if(!($payload["PrecioAutomatico"] ?? null)){
            $payload["PrecioFinal"] = $finalPriceIVA ? $payload["PrecioUnitario"] : $this->price->finalPrice($payload["PrecioUnitario"], $payload["Iva"], true);
            $payload["PrecioUnitario"] = $finalPriceIVA ? $this->price->finalPrice($payload["PrecioUnitario"], $payload["Iva"]) : $payload["PrecioUnitario"];
        }

        if (!($payload["PrecioAutomatico"] ?? null) && $payload["Rentabilidad"] > 0){
            $payload["PrecioFinal"] = $this->price->finalPriceRound($payload["PrecioFinal"]);
        }
           

        $payload["Nombre"] = strtoupper($payload["Nombre"]);
        $payload["Codigo"] = strtoupper($payload["Codigo"]);
        $payload["IDUsuario"] = JWTAuth::id();
        $payload["IDPlanDeCuentaVentas"] = ($payload["IDPlanDeCuentaVentas"] ??  null && JWTAuth::user()->UsaPlanCorporativo) ? $payload["IDPlanDeCuentaVentas"] : null;
        $payload["IDPlanDeCuentaCompras"] = ($payload["IDPlanDeCuentaCompras"] ??  null && JWTAuth::user()->UsaPlanCorporativo) ? $payload["IDPlanDeCuentaCompras"] : null;
        $payload["IDPlanDeCuentaMercaderia"] = ($payload["IDPlanDeCuentaMercaderia"] ??  null && JWTAuth::user()->UsaPlanCorporativo) ? $payload["IDPlanDeCuentaMercaderia"] : null;
        $payload["FechaModificacionPrecio"] = $this->parseTimestamp(date("Y-m-d H:i:s"));
        $payload["Stock"] = 0;
        $payload["Observaciones"] = $payload["Observaciones"] ?? '';
        $payload["CodigoBarras"] = $payload["CodigoBarras"] ?? '';
        $payload["ConDespacho"] = $payload["ConDespacho"] ?? false;
        $payload["StockMinimo"] = $payload["StockMinimo"] ?? null;
        $payload["AplicaRG5329"] = $payload["AplicaRG5329"] ?? false;
        $payload['Descripcion'] = $payload["Descripcion"] ?? "";

        if(JWTAuth::country() !== 'ar')
            unset($payload["AplicaRG5329"]);
    }

    protected function setComboValues($combo, &$items)
    {
        foreach ($combo as $comboItem) {
            $items[] = ["IDConceptoItem" => $comboItem["item"], "Cantidad" => $comboItem["quantity"]];
        }
    }


    public function getProductsIdsByCurrency(int $currencyId): \Illuminate\Database\Eloquent\Collection
    {   
        return $this->repository->getProductsIdsByCurrency($currencyId);
    }
}

