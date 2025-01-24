<?php
namespace App\Repositories\Mssql;

use App\Enums\ReceiptTypeEnum;
use App\Enums\StockMovementTypeEnum;
use App\Models\Concept;
use App\Models\Kardex;
use App\Models\PriceHistorical;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Traits\CrudTrait;
use Illuminate\Support\Facades\DB;

class KardexRepository{

    use CrudTrait;

    public function saveKardex(
        $concept,
        StockMovementTypeEnum $moveType,
        ?int $userId = null,
        ?float $quantity = null,
        ?int $receiptId = null,
        int $quantityDecimals = 2
    ): void {
        if (is_null($concept) || is_null($quantity)) {
            return;
        }

        $userId = $userId ?? JWTAuth::id();
        $conceptId = $concept->IDConcepto;
        $currentStock = $this->getTotalStock($conceptId);

        [$quantity, $issueDate] = $this->handleSpecificMovements($moveType, $receiptId, $quantity);

        $weightedAveragePrice = $this->calculateWeightedAveragePrice(
            $concept,
            $issueDate,
            $moveType,
            $quantity,
            $currentStock,
            $quantityDecimals
        );

        $payload = $this->preparePayload(
            $userId,
            $receiptId,
            $quantity,
            $currentStock,
            $issueDate,
            $moveType,
            $concept,
            $weightedAveragePrice
        );

        Transactions::createSql(new Kardex, $payload);
    }

    public function reprocessPPP($conceptId, $date = null){
        $kardex = Kardex::where("IDConcepto", $conceptId)
            ->where('Fecha', '>=', $date ?? date('Y-m-d H:i:s'))
            ->orderBy('Fecha')
            ->get();
    
        if($kardex->count() > 0){

            $historicalPrice = PriceHistorical::where('IDConcepto', $conceptId)->user()->get();
            $internalCost = Concept::where('IDConcepto', $conceptId)->first()?->CostoInterno;

            $pmp = null;
            $total = null;
            $quantity = null;
            $unitPrice = null;
            $totalAux = null;
                   
            $previousKardex = Kardex::where('IDConcepto', $conceptId)
                ->where('Fecha', '<', $date ?? date('Y-m-d H:i:s'))
                ->orderBy('Fecha', 'desc')
                ->first();
            
            foreach($kardex as $item) {
                if(!$previousKardex){
                    $quantity = $item->Cantidad;
                    $total = $item->StockGlobal;
                    $pmp = $item->PPP;
                    $unitPrice = $item->PrecioUnitario;
                }
                
                if($previousKardex){
                    $quantity = $previousKardex->Cantidad;
                    $total = $previousKardex->StockGlobal;
                    $pmp = $previousKardex->PPP;
                    $unitPrice = $pmp;

                    //refactor usar enum para los tipos
                    if($item->TipoMovimiento === "Compra"){}
                    else if($item->TipoMovimiento === "Comprobante"){}
                    else
                        $totalAux = $item->Cantidad;
                    
                    $total = $totalAux;
                }

                $quantity = $item->Cantidad;

                if($total == 0){
                    if($historicalPrice->count() > 0){
                        $hPrice = $historicalPrice->where("Fecha", '<=', $item->Fecha)->sortByDesc("Fecha")->first();

                        if($hPrice){
                            $pmp = $unitPrice = $hPrice->CostoInterno ?? $internalCost;
                        }else{
                            $pmp = $unitPrice = $internalCost;
                        }
                    }else{
                        $unitPrice = $internalCost;
                        $pmp = $internalCost;
                    }
                }
                
                $item->StockGlobal = $total;
                $item->PrecioUnitario = $unitPrice;
                $item->PPP = $pmp;
                
                Kardex::where('IDKardex', $item->IDKardex)->update([
                    "StockGlobal" => $total,
                    "PrecioUnitario" => $unitPrice,
                    "PPP" => $pmp,
                ]);
            }
        }
    }

    public function deleteKardexReg(int $receiptId): void
    {
       Kardex::with('concept')->where('IDComprobante', $receiptId)->delete();
    }

    private function getTotalStock(int $conceptId)
    {
        return resolve(ConceptsStockRepository::class)->getTotalStock($conceptId)['stock'];
    }

    private function handleSpecificMovements(StockMovementTypeEnum $movementType, ?int $receiptId, float $quantity): array
    {
        if ($movementType->is(StockMovementTypeEnum::Compra)) {
            return $this->handlePurchaseMovement($receiptId, $quantity);
        } elseif ($movementType->is(StockMovementTypeEnum::Comprobante)) {
            return $this->handleReceiptMovement($receiptId, $quantity);
        }

        return [$quantity, now()];
    }

    private function handlePurchaseMovement(?int $receiptId, float $quantity): array
    {
        $purchase = resolve(PurchaseRepository::class)->getById($receiptId);
        $issueDate = $purchase->FechaEmision ?? now();

        if ($purchase && ReceiptTypeEnum::isCreditNote($purchase->Tipo)) {
            $quantity = -$quantity;
        }

        return [$quantity, $issueDate];
    }

    private function handleReceiptMovement(?int $receiptId, float $quantity): array
    {
        $receipt = resolve(ReceiptRepository::class)->getReceiptsById($receiptId);
        $issueDate = $receipt->FechaComprobante ?? now();

        if ($receipt && ReceiptTypeEnum::isCreditNote($receipt->TipoComprobante)) {
            $quantity = -$quantity;
        }

        return [$quantity, $issueDate];
    }

    private function calculateWeightedAveragePrice($concept, $issueDate, $movementType, $quantity, $currentStock, int $quantityDecimals): float
    {
        $weightedAveragePrice = 1;

        if (in_array($concept->Tipo, ['P', 'C'])) {
            $procedure = $concept->Tipo === 'P'
                ? 'ObtenerPrecioMedioPonderado'
                : 'ObtenerPrecioMedioPonderadoCombo';

            $weightedAveragePrice = DB::select("SELECT dbo.{$procedure}(?, ?) as pmp", [
                $concept->IDConcepto,
                $issueDate->format('Y-m-d H:i:s.u')
            ])[0]->pmp ?? $weightedAveragePrice;
        }

        if (StockMovementTypeEnum::ActualizacionCosto->equals($movementType) && $currentStock > 0) {
            $weightedAveragePrice = round(
                ($weightedAveragePrice + $concept->CostoInterno) / 2,
                $quantityDecimals
            );
        }

        return $weightedAveragePrice;
    }

    private function preparePayload($userId, $receiptId, $quantity, $currentStock, $issueDate, $movementType, $concept, $weightedAveragePrice): array
    {
        $payload = [
            'Fecha' => $issueDate,
            'IDUsuario' => $userId,
            'IDConcepto' => $concept->IDConcepto,
            'TipoMovimiento' => $movementType->value,
            'IDComprobante' => $receiptId,
            'Cantidad' => $quantity,
            'StockGlobal' => $currentStock,
            'PrecioUnitario' => $movementType->is(StockMovementTypeEnum::ActualizacionCosto)
                ? $concept->CostoInterno
                : ($quantity > 0 ? $concept->CostoInterno : $weightedAveragePrice),
            'PPP' => $weightedAveragePrice === 0 ? $concept->CostoInterno : $weightedAveragePrice,
        ];

        return $payload;
    }
}
