<?php
namespace App\Repositories\Mssql;

use App\Enums\ReceiptTypeEnum;
use App\Models\Kardex;
use App\Enums\MoveType;
use App\Models\Concept;
use App\Traits\CrudTrait;
use App\Models\PriceHistorical;
use DateTime;
use Illuminate\Support\Facades\DB;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;

class KardexRepository{

    use CrudTrait;

    public function saveKardex(
        $concept,
        MoveType $moveType,
        ?int $userId = null,
        ?float $quantity = 0,
        ?int $receiptId = null,
        int $quantityDecimals = 2
    ): void {

        if (is_null($concept)) {
            return;
        }

        $userId = $userId ?? JWTAuth::id();
        $currentStock = $this->getTotalStock($concept);

        [$quantity, $issueDate] = $this->handleSpecificMovements($moveType, $receiptId, $quantity);

        $weightedAveragePrice = $this->calculateWeightedAveragePrice($concept);
        if (MoveType::ACT->equals($moveType->value)) {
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
    }

    /**
     * Reprocesa el Precio Promedio Ponderado (PPP) para un concepto desde una fecha determinada
     *
     * @param int $conceptId ID del concepto a reprocesar
     * @param DateTime|null $date Fecha desde la cual se realizará el reproceso
     * @return void
     */
    public function reprocessPPP(int $conceptId, DateTime $date = null): void
    {
        $startDate = $date ?? now();

        $kardexItems = $this->getKardexItemsFromDate($conceptId, $startDate);
        if ($kardexItems->isEmpty()) {
            return;
        }

        $historicalPrice = $this->getHistoricPrice($conceptId);
        $internalCost = $this->getInternalCost($conceptId);
        [$quantity, $total, $ppp] = $this->getPreviousStockValues($conceptId, $startDate);

        foreach ($kardexItems as $item) {

            if ($this->isEmptyStockData($quantity, $total, $ppp)) {
                $total = $item->StockGlobal;
                $ppp = $item->PPP;
                $unitPrice = $item->PrecioUnitario;
            } else {
                $unitPrice = $ppp;
                $totalAux = $this->calculateNewTotalStock($item, $total);

                if (MoveType::Purchase->equals($item->TipoMovimiento) && $item->Cantidad > 0) {
                    $ppp = $this->calculateNewAveragePrice($item, $total, $ppp, $totalAux);
                    $unitPrice = $item->PrecioUnitario;
                }

                $total = $totalAux;
            }
            $quantity = $item->Cantidad;

            if ($total == 0) {
                [$ppp, $unitPrice] = $this->determineZeroStockPrices($historicalPrice, $internalCost, $item);
            }

            $this->updateKardexValues($item->IDKardex, $total, $unitPrice, $ppp);
        }
    }

    public function deleteKardexReg(int $receiptId): void
    {
       Kardex::with('concept')->where('IDComprobante', $receiptId)->delete();
    }

    /**
     * Obtiene los registros de Kardex desde una fecha específica
     */
    private function getKardexItemsFromDate(int $conceptId, $date): \Illuminate\Database\Eloquent\Collection
    {
        return Kardex::where("IDConcepto", $conceptId)
            ->where('Fecha', '>=', $date)
            ->orderBy('Fecha')
            ->get();
    }

    /**
     * Obtiene los valores de stock previo (cantidad, total y PPP)
     */
    private function getPreviousStockValues(int $conceptId, $date): array
    {
        $previousKardex = Kardex::where('IDConcepto', $conceptId)
            ->where('Fecha', '<', $date)
            ->orderBy('Fecha', 'desc')
            ->first();

        if (!empty($previousKardex)) {
            return [
                $previousKardex->Cantidad,
                $previousKardex->StockGlobal,
                $previousKardex->PPP
            ];
        }

        return [0, 0, 0];
    }

    /**
     * Verifica si los datos de stock están vacíos
     */
    private function isEmptyStockData(float $quantity, float $totalStock, float $averagePrice): bool
    {
        return $quantity == 0 && $totalStock == 0 && $averagePrice == 0;
    }

    /**
     * Calcula el nuevo stock total basado en el tipo de movimiento
     */
    private function calculateNewTotalStock($item, float $currentTotal): float
    {
        if (MoveType::Purchase->equals($item->TipoMovimiento) || MoveType::Receipt->equals($item->TipoMovimiento)) {
            return $currentTotal + $item->Cantidad;
        }

        return $item->Cantidad;
    }

    /**
     * Calcula el nuevo precio promedio ponderado
     */
    private function calculateNewAveragePrice($item, float $total, float $currentPPP, float $totalAux): float
    {
        if ($total <= 0) {
            return round($item->PrecioUnitario, 2);
        }
        return round((($total * $currentPPP) + ($item->Cantidad * $item->PrecioUnitario)) / $totalAux, 2);
    }

    /**
     * Determina los precios cuando el stock llega a cero
     */
    private function determineZeroStockPrices($historicalPrice, ?float $internalCost, $item): array
    {
        if (!empty($historicalPrice)) {
            $aux = $historicalPrice->where("Fecha", '<=', $item->Fecha)->sortByDesc("Fecha")->first();

            if (!empty($aux)) {
                $internalCostAux = $aux->CostoInterno ?? $internalCost;
                return [$internalCostAux, $internalCostAux];
            }
        }

        return [$internalCost, $internalCost];
    }

    /**
     * Actualiza los valores en la tabla Kardex
     */
    private function updateKardexValues(int $kardexId, float $totalStock, float $unitPrice, float $averagePrice): void
    {
        Kardex::where('IDKardex', $kardexId)->update([
            "StockGlobal" => $totalStock,
            "PrecioUnitario" => $unitPrice,
            "PPP" => $averagePrice,
        ]);
    }

    /**
     * Obtiene el costo interno del concepto
     */
    private function getInternalCost(int $conceptId): ?float
    {
        return Concept::where('IDConcepto', $conceptId)
            ->value('CostoInterno');
    }

    /**
     * Obtiene el precio histórico del concepto
     */
    private function getHistoricPrice(int $conceptId): \Illuminate\Database\Eloquent\Collection
    {
        return PriceHistorical::where('IDConcepto', $conceptId)->user()->get();
    }

    private function getTotalStock($concept)
    {
        return resolve(ConceptsStockRepository::class)->getTotalStock($concept)['stock'];
    }

    private function handleSpecificMovements(MoveType $movementType, ?int $receiptId, float $quantity): array
    {
        if (MoveType::Purchase->value == $movementType->value) {
            return $this->handlePurchaseMovement($receiptId, $quantity);
        }

        if (MoveType::Receipt->value == $movementType->value) {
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

    private function calculateWeightedAveragePrice($concept): float
    {
        $weightedAveragePrice = 1;

        if (in_array($concept->Tipo, ['P', 'C'])) {
            $procedure = $concept->Tipo === 'P'
                ? 'ObtenerPrecioMedioPonderado'
                : 'ObtenerPrecioMedioPonderadoCombo';

            $weightedAveragePrice = DB::select("SELECT dbo.{$procedure}(?, ?) as pmp", [
                $concept->IDConcepto,
                date("Y-m-d H:i:s")
            ])[0]->pmp ?? $weightedAveragePrice;
        }

        return $weightedAveragePrice;
    }

    private function preparePayload($userId, $receiptId, $quantity, $currentStock, $issueDate, $movementType, $concept, $weightedAveragePrice): array
    {
        $pmpFinal = $concept->CostoInterno;
        if ($currentStock > 0) {
            $pmpFinal = round(($weightedAveragePrice + $concept->CostoInterno) / 2, JWTAuth::user()->config()->where("Nombre", "CantidadDecimalesImporte")->value('Valor'));
        }
        return [
            'Fecha' => $issueDate,
            'IDUsuario' => $userId,
            'IDConcepto' => $concept->IDConcepto,
            'TipoMovimiento' => $movementType->value,
            'IDComprobante' => $receiptId,
            'Cantidad' => $quantity,
            'StockGlobal' => $currentStock,
            'PrecioUnitario' => $concept->CostoInterno,
            'PPP' => $pmpFinal,
        ];
    }
}
