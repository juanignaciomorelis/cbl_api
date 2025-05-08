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
     * @param int $decimal
     * @return void
     */
    public function reprocessPPP(int $conceptId, DateTime $date = null, int $decimal = 2): void
    {
        $startDate = $date ?? now();

        $kardexItems = $this->getKardexItems($conceptId, $startDate);
        if ($kardexItems->isEmpty()) {
            return;
        }

        $historicalPrice = $this->getHistoricalPrices($conceptId, $startDate);
        $internalCost = Concept::where('IDConcepto', $conceptId)->value('CostoInterno');
        [$quantity, $total, $ppp] = $this->getPreviousValues($conceptId, $startDate);

        // Variables para almacenar los valores calculados sin actualizar los registros
        $lastItem = null;
        $finalPPP = $ppp;
        $finalTotal = $total;
        $finalUnitPrice = $ppp;

        foreach ($kardexItems as $item) {
            [$calculatedPPP, $calculatedTotal, $calculatedUnitPrice] = $this->calculateValues(
                $item,
                $quantity,
                $total,
                $ppp,
                $decimal,
                $historicalPrice,
                $internalCost
            );

            $quantity = $item->Cantidad;

            // Guardar referencia al último ítem
            $lastItem = $item;
            $finalPPP = $calculatedPPP;
            $finalTotal = $calculatedTotal;
            $finalUnitPrice = $calculatedUnitPrice;
        }

        if ($lastItem) {
            // Actualizar el último ítem con los valores calculados
            $this->updateKardexItem($lastItem, $finalTotal, $finalUnitPrice, $finalPPP);
        }
    }

    public function deleteKardexReg(int $receiptId): void
    {
       Kardex::with('concept')->where('IDComprobante', $receiptId)->delete();
    }

    private function getTotalStock($concept)
    {
        return resolve(ConceptsStockRepository::class)->getTotalStock($concept)['stock'];
    }

    private function handleSpecificMovements(MoveType $movementType, ?int $receiptId, float $quantity): array
    {
        if (MoveType::Purchase->equals($movementType->value)) {
            return $this->handlePurchaseMovement($receiptId, $quantity);
        }

        if (MoveType::Receipt->equals($movementType->value)) {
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

    private function getKardexItems(int $conceptId, DateTime $startDate)
    {
        return Kardex::where("IDConcepto", $conceptId)
            ->whereDate('Fecha', '>=', $startDate)
            ->orderBy('Fecha')
            ->get();
    }

    private function getHistoricalPrices(int $conceptId, DateTime $startDate)
    {
        return PriceHistorical::where('IDConcepto', $conceptId)
            ->whereDate('Fecha', '>=', $startDate)
            ->get();
    }

    private function getPreviousValues(int $conceptId, DateTime $startDate): array
    {
        $previousRecord = Kardex::where('IDConcepto', $conceptId)
            ->whereDate('Fecha', '<', $startDate)
            ->orderBy('Fecha', 'DESC')
            ->first();

        return $previousRecord
            ? [$previousRecord->Cantidad, $previousRecord->StockGlobal, $previousRecord->PPP]
            : [0, 0, 0];
    }

    private function calculateValues($item, $quantity, $total, $ppp, $decimal, $historicalPrice, $internalCost): array
    {
        if ($this->isInitialState($quantity, $total, $ppp)) {
            return $this->getInitialValues($item);
        }

        $unitPrice = $ppp;
        $total = $this->calculateNewTotal($item, $total);

        if (MoveType::Purchase->equals($item->TipoMovimiento)) {
            [$ppp, $unitPrice] = $this->calculatePurchaseValues($item, $total, $ppp, $decimal);
        }

        if ($total == 0) {
            $ppp = $this->determineZeroStockPrices($historicalPrice, $internalCost, $item);
            $unitPrice = $ppp;
        }

        return [$ppp, $total, $unitPrice];
    }

    private function isInitialState($quantity, $total, $ppp): bool
    {
        return $quantity == 0 && $total == 0 && $ppp == 0;
    }

    private function getInitialValues($item): array
    {
        return [$item->PPP, $item->StockGlobal, $item->PrecioUnitario];
    }

    private function calculateNewTotal($item, $total): float
    {
        if (MoveType::valueIn($item->TipoMovimiento, [MoveType::Purchase, MoveType::Receipt])) {
            return $total + $item->Cantidad;
        }
        return $item->Cantidad;
    }

    private function calculatePurchaseValues($item, $total, $ppp, $decimal): array
    {
        if ($item->Cantidad <= 0) {
            return [$ppp, $ppp];
        }

        $newPpp = $total > 0
            ? round((($total * $ppp) + ($item->Cantidad * $item->PrecioUnitario)) / ($total + $item->Cantidad), $decimal)
            : round($item->PrecioUnitario, $decimal);

        return [$newPpp, $item->PrecioUnitario];
    }

    private function determineZeroStockPrices($historicalPrice, $internalCost, $item)
    {
        if ($historicalPrice->isEmpty()) {
            return [$internalCost, $internalCost];
        }

        $lastPrice = $historicalPrice
            ->where('Fecha', '<=', $item->Fecha)
            ->sortByDesc('Fecha')
            ->first();


        return $lastPrice ? ($lastPrice->CostoInterno ?? $internalCost) : $internalCost;
    }

    private function updateKardexItem($item, $total, $unitPrice, $ppp): void
    {
        $item->update([
            'StockGlobal' => $total,
            'PrecioUnitario' => $unitPrice,
            'PPP' => $ppp
        ]);
    }
}
