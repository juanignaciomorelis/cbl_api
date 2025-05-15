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

class KardexRepository
{

    use CrudTrait;

    public function saveKardex(
        Concept $concept,
        MoveType $moveType,
        ?int $userId = null,
        ?float $quantity = 0,
        ?int $receiptId = null,
        int $quantityDecimals = 2
    ): void
    {
        if (MoveType::Booking->equals($moveType)) {
            return;
        }

        // Obtener fecha y ajustar cantidad según el tipo de movimiento
        [$adjustedQuantity, $issueDate] = $this->handleSpecificMovements($moveType, $receiptId, $quantity);

        // Calcular precio medio ponderado (PPP)
        $weightedAveragePrice = $this->calculateWeightedAveragePrice($concept);

        // Obtener stock global actual
        $currentStock = $this->getTotalStock($concept);

        $weightedAveragePrice = match ($moveType) {
            MoveType::Purchase => $this->calculatePPPForPurchase(
                $currentStock,
                $adjustedQuantity,
                $weightedAveragePrice,
                $concept->CostoInterno,
                $quantityDecimals
            ),
            MoveType::ACT => $this->calculatePPPForCostUpdate(
                $currentStock,
                $weightedAveragePrice,
                $concept->CostoInterno,
                $quantityDecimals
            ),
            default => $weightedAveragePrice
        };

        // Preparar datos para el registro
        $payload = $this->preparePersistenceData(
            $moveType,
            $userId,
            $concept,
            $adjustedQuantity,
            $currentStock,
            $weightedAveragePrice,
            $receiptId,
            $issueDate
        );

        Transactions::createSql(new Kardex, $payload);
    }

    /**
     * Reprocesa el Precio Promedio Ponderado (PPP) para un concepto desde una fecha determinada
     *
     * @param Concept $concept
     * @param DateTime|null $date Fecha desde la cual se realizará el reproceso
     * @param int $decimal
     * @return void
     */
    public function reprocessPPP(Concept $concept, DateTime $date = null, int $decimal = 2): void
    {
        $userId = JWTAuth::user()->id;
        $date = $date ?? now();

        // Obtener todos los registros de kardex desde la fecha indicada
        $kardexItems = $this->getKardexItems($concept->IDConcepto, $date);

        if ($kardexItems->isEmpty()) {
            return;
        }

        // Obtener el historial de precios y el costo interno actual
        $historicalPrices = $this->getHistoricalPrices($concept->IDConcepto, $date);
        $internalCost = $concept->CostoInterno;

        // Verificar si hay algún registro anterior para usarlo como base
        [$quantity, $total, $ppp] = $this->getPreviousValues($concept->IDConcepto, $date);

        // Procesar cada registro de kardex
        foreach ($kardexItems as $item) {
            [$ppp, $total, $unitPrice] = $this->calculateValues(
                $item,
                $quantity,
                $total,
                $ppp,
                $decimal,
                $historicalPrices,
                $internalCost
            );

            $quantity = $item->Cantidad;

            // Actualizar el registro de kardex
            $this->updateKardexItem($item, $total, $unitPrice, $ppp);
        }

    }

    public function deleteKardexReg(int $receiptId): void
    {
        Kardex::with('concept')->where('IDComprobante', $receiptId)->delete();
    }

    //--------------- Save Kardex ----------------

    private function getTotalStock($concept)
    {
        return resolve(ConceptsStockRepository::class)->getTotalStock($concept)['stock'];
    }

    /**
     * Calcula el PPP para un movimiento de compra
     */
    private function calculatePPPForPurchase(
        float $stockGlobal,
        float $quantity,
        float $precioMedioPonderado,
        float $internalCost,
        int   $quantityDecimals
    ): float
    {
        $QOld = $stockGlobal - $quantity;

        if ($QOld > 0 && $stockGlobal != 0) {
            return round(
                (($QOld * $precioMedioPonderado) + ($quantity * $internalCost)) / $stockGlobal,
                $quantityDecimals
            );
        }

        return $internalCost;
    }

    /**
     * Calcula el PPP para un movimiento de actualización de costo
     */
    private function calculatePPPForCostUpdate(
        float $stockGlobal,
        float $precioMedioPonderado,
        float $internalCost,
        int   $quantityDecimals
    ): float
    {
        if ($stockGlobal > 0) {
            return round(
                (($precioMedioPonderado + $internalCost) / 2),
                $quantityDecimals
            );
        }

        return $internalCost;
    }

    private function handleSpecificMovements(MoveType $movementType, ?int $receiptId, float $quantity): array
    {
        return match ($movementType) {
            MoveType::Purchase => $this->handlePurchaseMovement($receiptId, $quantity),
            MoveType::Receipt => $this->handleReceiptMovement($receiptId, $quantity),
            default => [$quantity, now()]
        };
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
            $conceptRepository = resolve(ConceptsRepository::class);
            $result = $concept->Tipo === 'P'
                ? $conceptRepository->getWeightedAveragePrice($concept->IDConcepto)
                : $conceptRepository->getWeightedAverageComboPrice($concept->IDConcepto);

            $weightedAveragePrice = !empty($result) && isset($result[0]->wap) ? $result[0]->wap : 1;
        }

        return $weightedAveragePrice;
    }

    private function preparePersistenceData(
        MoveType $moveType,
        ?int     $userId,
                 $concept,
        float    $quantity,
        float    $stockGlobal,
        float    $ppp,
        ?int     $receiptId,
                 $issueDate
    ): array
    {
        if (MoveType::ACT->equals($moveType)) {
            return [
                'Fecha' => $issueDate,
                'IDUsuario' => $userId,
                'IDConcepto' => $concept->IDConcepto,
                'TipoMovimiento' => $moveType->value,
                'IDComprobante' => $receiptId,
                'Cantidad' => $quantity,
                'StockGlobal' => $stockGlobal,
                'PrecioUnitario' => $concept->CostoInterno,
                'PPP' => $ppp
            ];
        }

        $unitPrice = MoveType::Purchase->equals($moveType) && $quantity > 0
            ? $concept->CostoInterno
            : $ppp;

        return [
            'Fecha' => $issueDate,
            'IDUsuario' => $userId,
            'IDConcepto' => $concept->IDConcepto,
            'TipoMovimiento' => $moveType->value,
            'IDComprobante' => $receiptId,
            'Cantidad' => $quantity,
            'StockGlobal' => $stockGlobal,
            'PrecioUnitario' => $unitPrice,
            'PPP' => ($stockGlobal == 0 ? $concept->CostoInterno : $ppp)
        ];
    }

    //----------------- End Save Kardex ----------------

    /**
     * Obtiene los registros de kardex para un concepto desde una fecha determinada
     */
    private function getKardexItems(int $conceptId, DateTime $startDate)
    {
        return Kardex::where("IDConcepto", $conceptId)
            ->where('IDUsuario', JWTAuth::user()->id)
            ->whereDate('Fecha', '>=', $startDate)
            ->orderBy('Fecha')
            ->get();
    }

    /**
     * Obtiene el historial de precios para un concepto desde una fecha determinada
     */
    private function getHistoricalPrices(int $conceptId, DateTime $startDate)
    {
        return PriceHistorical::where('IDConcepto', $conceptId)
            ->where('IDUsuario', JWTAuth::user()->id)
            ->whereDate('Fecha', '>=', $startDate)
            ->get();
    }

    /**
     * Obtiene los valores previos (cantidad, total y PPP) para un concepto antes de la fecha indicada
     */
    private function getPreviousValues(int $conceptId, DateTime $startDate): array
    {
        $previousRecord = Kardex::where('IDConcepto', $conceptId)
            ->where('IDUsuario', JWTAuth::user()->id)
            ->whereDate('Fecha', '<', $startDate)
            ->orderBy('Fecha', 'DESC')
            ->first();

        return $previousRecord
            ? [$previousRecord->Cantidad, $previousRecord->StockGlobal, $previousRecord->PPP]
            : [0, 0, 0];
    }

    /**
     * Calcula los nuevos valores (PPP, total y precio unitario) para un registro de kardex
     */
    private function calculateValues($item, $quantity, $total, $ppp, $decimal, $historicalPrices, $internalCost): array
    {
        // Si no hay registros anteriores, usar valores del registro actual
        if ($this->isInitialState($quantity, $total, $ppp)) {
            return [$item->PPP, $item->StockGlobal, $item->PrecioUnitario];
        }

        $unitPrice = $ppp;

        // Calcular según el tipo de movimiento
        if (MoveType::Purchase->equals($item->TipoMovimiento)) {
            $auxTotal = $total + $item->Cantidad;

            if ($item->Cantidad > 0 && $total > 0) {
                $ppp = round(
                    (($total * $ppp) + ($item->Cantidad * $item->PrecioUnitario)) / $auxTotal,
                    $decimal
                );
                $unitPrice = $item->PrecioUnitario;
            }
        } elseif (MoveType::Receipt->equals($item->TipoMovimiento)) {
            $auxTotal = $total + $item->Cantidad;
        } elseif (MoveType::ACT->equals($item->TipoMovimiento)) {
            $auxTotal = 0;
        } else {
            $auxTotal = $item->Cantidad;
        }

        $total = $auxTotal;

        // Si el stock es cero, determinar el precio desde el historial o usar el costo interno
        if ($total == 0) {
            [$ppp, $unitPrice] = $this->determinePriceForZeroStock(
                $historicalPrices,
                $internalCost,
                $item->Fecha
            );
        }

        return [$ppp, $total, $unitPrice];
    }

    /**
     * Verifica si es el estado inicial (sin registros previos)
     */
    private function isInitialState($quantity, $total, $ppp): bool
    {
        return $quantity == 0 && $total == 0 && $ppp == 0;
    }

    /**
     * Determina el precio para cuando el stock es cero
     */
    private function determinePriceForZeroStock($historicalPrices, $internalCost, $date): array
    {
        if ($historicalPrices->isEmpty()) {
            return [$internalCost, $internalCost];
        }

        $lastPrice = $historicalPrices
            ->where('Fecha', '<=', $date)
            ->sortByDesc('Fecha')
            ->first();

        if ($lastPrice) {
            $price = $lastPrice->CostoInterno ?? $internalCost;
            return [$price, $price];
        }

        return [$internalCost, $internalCost];
    }

    /**
     * Actualiza un registro de kardex
     */
    private function updateKardexItem($item, $total, $unitPrice, $ppp): void
    {
        $item->update([
            'StockGlobal' => $total,
            'PrecioUnitario' => $unitPrice,
            'PPP' => $ppp
        ]);
    }
}
