<?php

namespace App\Http\Services;

use App\Enums\MoveType;
use App\Models\Concept;
use App\Models\ComboConcept;
use App\Traits\ConceptTrait;
use App\Http\Services\Service;
use Illuminate\Support\Facades\DB;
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
use App\Http\Services\CalculateService;
use App\Models\PaymentsDetail;
use App\Models\Subscription;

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
        public CalculateService $calculateService,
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
            $this->updateSubscriptionsDetails($conceptDb);
        }

        if ($conceptDb->isDirty('StockMinimo') && $payload['Tipo'] != 'S') {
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

        if ($conceptDb->Estado != "A")  $this->integrationPubConfig->updateIntegrationByConcept($conceptDb->IDConcepto);

        $this->subscription->recalculateSubscription($conceptDb->IDConcepto, $conceptDb->PrecioUnitario);
        //unset($conceptDb->stock);

        if($payload["Estado"] === "I" && $payload["Tipo"] != "C") $this->disableCombo($id);

        $conceptDb->save();
        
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
                $store = (JWTAuth::country() == 'ar') ? 'dbo.ActualizarPreciosCombosMasivoConRedondeo':'dbo.ActualizarPreciosCombosConRedondeo';
                Transactions::runProcedure("exec $store ?,?,?", [JWTAuth::id(), $ids, $rounding]);
                return;
            }
            
            $store = (JWTAuth::country() == 'ar') ? 'dbo.ActualizarPreciosCombosMasivo':'dbo.ActualizarPreciosCombos';
            Transactions::runProcedure("exec $store ?,?", [JWTAuth::id(), $ids]);
        }
    }

    public function sanitize(&$payload)
    {
        $withIva = JWTAuth::user()->UsaPrecioFinalConIVA; //precio unitario con el IVA incluído
        $payload["PrecioAutomatico"] = ($payload["PrecioAutomatico"] ?? null && $payload["Tipo"] === "C") ? true : false;
        $payload["MostrarDetallado"] = ($payload["MostrarDetallado"] ?? null && $payload["Tipo"] === "C")  ? true : false;
        $payload["Visible"] = $payload["Visible"] ?? true; 
        $payload["CostoInterno"] = $payload["CostoInterno"] ?? 0;
        $payload["Rentabilidad"] = $payload["Rentabilidad"] ?? 0;

        if($payload["Tipo"] == "C" && ($payload["PrecioAutomatico"] ?? null)){
            $payload["CostoInterno"] = 0;
            $payload["PrecioUnitario"] = 0;
            $payload["PrecioFinal"] = 0;
        }

        if (!($payload["PrecioAutomatico"] ?? null) && $payload["Rentabilidad"] > 0){
            $payload["PrecioUnitario"] = $this->calculateService->calculatePrice($payload["CostoInterno"], $payload["Iva"], $payload["Rentabilidad"], $withIva);
        }

        if(!($payload["PrecioAutomatico"] ?? null)){
            $payload["PrecioFinal"] = $withIva ? $payload["PrecioUnitario"] : $this->calculateService->calculatePrice($payload["PrecioUnitario"], $payload["Iva"], null, true);
            $payload["PrecioUnitario"] = $withIva ? $this->calculateService->calculatePrice($payload["PrecioUnitario"], $payload["Iva"], null) : $payload["PrecioUnitario"];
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
        $payload['Foto'] = $payload["Foto"] ?? null;
        $payload['CodigoProveedor'] = $payload["CodigoProveedor"] ?? null;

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


    private function disableCombo($id){
        $combos = ComboConcept::where('IDConceptoItem', $id)->pluck('IDConceptoCombo')->toArray();
        if ($combos) {
           return Concept::whereIn('IDConcepto', $combos)->update(['Estado' => 'I']);
        }
    }

    //Solucion temporal en lo que se revisa la duplicidad de codigo y se crea un repository
    private function updateSubscriptionsDetails($conceptDb) {
        $subscriptionWithDetails = Subscription::with('detailsSubscriptions')
            ->whereHas('detailsSubscriptions', 
                function ($q) use ($conceptDb) { $q->where('IDConcepto', $conceptDb->IDConcepto);}
            )
            ->get();

        //Logica basada en .net
        if ($subscriptionWithDetails->count() > 0) {
            foreach ($subscriptionWithDetails as $subscription) {
                $total = 0;
                foreach ($subscription->detailsSubscriptions as $detail) {
                    
                    if ($detail->IDConcepto == $conceptDb->IDConcepto) {
                        $detail->PrecioUnitario = $conceptDb->PrecioUnitario;
                        $detail->save(); 
                    }

                    // Recalcula el total basado en el precio actualizado y bonificación
                    $total += ($detail->PrecioUnitario - (($detail->PrecioUnitario * $detail->Bonificacion) / 100)) * $detail->Cantidad;
                }

                $subscription->PrecioUnitario = $total;
                $subscription->save(); 
            }
        };
    }
}

