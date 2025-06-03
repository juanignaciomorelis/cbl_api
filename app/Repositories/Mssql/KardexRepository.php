<?php

namespace App\Repositories\Mssql;

use App\Enums\MoveType;
use App\Enums\ReceiptTypeEnum;
use App\Models\Concept;
use App\Models\Kardex;
use App\Models\Purchase;
use App\Models\Receipt;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\Calculations\KardexPriceCalculator;
use App\Traits\CrudTrait;
use DateTime;
use Illuminate\Database\Eloquent\Collection;

class KardexRepository
{

    use CrudTrait;

    public function __construct(
        private readonly PriceHistoricalRepository $historicalRepository,
        private readonly KardexPriceCalculator     $calculator,
        private readonly ConceptsRepository        $conceptsRepository,
        private readonly ConceptsStockRepository   $conceptsStockRepository,
    )
    {
    }

    public function saveKardex(
        Concept               $concept,
        MoveType              $moveType,
        ?int                  $userId = null,
        ?float                $quantity = 0,
        Receipt|Purchase|null $model = null,
        int                   $quantityDecimals = 2
    ): void
    {
        if (MoveType::Booking->equals($moveType)) {
            return;
        }

        $date = date('Y-m-d');

        // Procesamiento de fechas y ajuste de cantidad según el tipo de movimiento
        list($date, $quantity) = $this->processMoveTypeSpecifics($moveType, $model, $quantity, $date);

        // Cálculo del precio promedio ponderado
        $stockGlobal = $this->getTotalStock($concept);
        $ppp = $this->calculator->calculateWeightedAveragePrice($concept, $moveType, $quantity, $stockGlobal, $quantityDecimals);

        // Preparación de payload según el tipo de movimiento
        $payload = $this->prepareKardexPayload(
            $concept,
            $moveType,
            $date,
            $userId,
            $model,
            $quantity,
            $stockGlobal,
            $ppp
        );

        Transactions::createSql(new Kardex, $payload);
    }

    public function reprocessWeightedAveragePrice(Concept $concept, ?DateTime $date = null, int $decimal = 2): void
    {
        $date = $date ?? now();

        // Obtener todos los registros de kardex desde la fecha indicada
        $kardexItems = Kardex::where("IDConcepto", $concept->IDConcepto)
            ->where('Fecha', '>=', $date->format('Y-m-d'))
            ->orderBy('Fecha')
            ->get();

        if ($kardexItems->isEmpty()) {
            return;
        }

        $historicalPrices = $this->historicalRepository->getHistoricalPrices($concept->IDConcepto, $date);
        $internalCost = $concept->CostoInterno;

        // Estado inicial (del registro anterior a la fecha de reproceso)
        $initialState = $this->getInitialState($concept, $date);
        $quantity = $initialState['quantity'];
        $total = $initialState['total'];
        $ppp = $initialState['ppp'];

        foreach ($kardexItems as $item) {
            list($total, $ppp, $unitPrice) = $this->recalculateKardexItem(
                $item,
                $quantity,
                $total,
                $ppp,
                $historicalPrices,
                $internalCost,
                $decimal
            );

            $quantity = $item->Cantidad;

            $item->update([
                'StockGlobal' => $total,
                'PrecioUnitario' => $unitPrice,
                'PPP' => $ppp
            ]);
        }
    }

    /**
     * Deletes a record associated with the given receipt ID.
     *
     * @param int $receiptId The identifier of the receipt to be deleted.
     * @return void
     */
    public function delete(int $receiptId): void
    {
        Kardex::where('IDComprobante', $receiptId)->delete();
    }

    public function deleteKardex(int $receiptId, DateTime $dateTime): void
    {
        $list = Kardex::with('concept')->where('IDComprobante', $receiptId)->get();

        if ($list->isEmpty()) {
            return;
        }

        $listConcepts = $list->pluck('concept')->unique();

        foreach ($listConcepts as $concept) {
            $this->reprocessWeightedAveragePrice($concept, $dateTime);
        }
    }

    //--------------- Save Kardex ----------------

    private function getTotalStock($concept)
    {
        return $this->conceptsStockRepository->getTotalStock($concept)['stock'];
    }

    private function processMoveTypeSpecifics(MoveType $moveType, Receipt|Purchase|null $model, float $quantity, $date): array
    {
        return match ($moveType) {
            MoveType::Purchase => $this->processPurchaseMove($model, $quantity, $date),
            MoveType::Receipt => $this->processReceiptMove($model, $quantity, $date),
            default => [$date, $quantity],
        };
    }

    /**
     * Process movement for a Purchase type
     */
    private function processPurchaseMove(?Purchase $purchase, float $quantity, $date): array
    {
        if ($purchase) {
            $date = $purchase->FechaEmision;
            if (ReceiptTypeEnum::isCreditNote($purchase->Tipo)) {
                $quantity = -$quantity;
            }
        }

        return [$date, $quantity];
    }

    /**
     * Process movement for a Receipt type
     */
    private function processReceiptMove(?Receipt $receipt, float $quantity, $date): array
    {
        if ($receipt) {
            $date = $receipt->FechaComprobante;
            if (!ReceiptTypeEnum::isCreditNote($receipt->TipoComprobante)) {
                $quantity = -$quantity;
            }
        }

        return [$date, $quantity];
    }

    private function prepareKardexPayload(
        Concept               $concept,
        MoveType              $moveType,
        string|DateTime       $date,
        ?int                  $userId,
        Receipt|Purchase|null $model,
        float                 $quantity,
        float                 $stockGlobal,
        float                 $ppp
    ): array
    {
        $userId = $userId ?? JWTAuth::id();

        $unitPrice = MoveType::ACT->equals($moveType)
            ? $concept->CostoInterno : $this->calculator->calculateUnitPrice($moveType, $quantity, $ppp, $concept);
        $auxPPP = MoveType::ACT->equals($moveType) ? $ppp : ($stockGlobal == 0 ? $concept->CostoInterno : $ppp);

        // Crear base del payload con campos comunes
        return [
            'Fecha' => $date,
            'IDUsuario' => $userId,
            'IDConcepto' => $concept->IDConcepto,
            'TipoMovimiento' => $moveType->value,
            'IDComprobante' => $this->getDocumentIdFromModel($model),
            'Cantidad' => $quantity,
            'StockGlobal' => $stockGlobal,
            'PrecioUnitario' => $unitPrice,
            'PPP' => $auxPPP,
        ];
    }

    private function getInitialState(Concept $concept, DateTime $date): array
    {
        $previousRecord = Kardex::where('IDConcepto', $concept->IDConcepto)
            ->where('Fecha', '<', $date->format('Y-m-d H:i:s'))
            ->orderBy('Fecha', 'DESC')
            ->first();

        if ($previousRecord) {
            return [
                'quantity' => $previousRecord->Cantidad,
                'total' => $previousRecord->StockGlobal,
                'ppp' => $previousRecord->PPP
            ];
        }

        return [
            'quantity' => 0,
            'total' => 0,
            'ppp' => 0
        ];
    }

    private function recalculateKardexItem(
        Kardex     $item,
        float      $quantity,
        float      $total,
        float      $ppp,
        Collection $historicalPrices,
        float      $internalCost,
        int        $decimal
    ): array
    {
        $unitPrice = $ppp;

        if ($this->isInitialState($quantity, $total, $ppp)) {
            return [$item->StockGlobal, $item->PPP, $item->PPP];
        }

        // Calcular nuevo stock total según tipo de movimiento
        $newTotal = $this->calculateNewStockTotal($item, $total);

        // Recalcular PPP para compras con cantidad positiva
        if (MoveType::Purchase->equals($item->TipoMovimiento) && $item->Cantidad > 0) {
            $ppp = $this->calculateNewPPP($total, $ppp, $item, $newTotal, $decimal);
            $unitPrice = $item->PrecioUnitario;
        }

        // Manejar caso especial de stock en cero
        if ($newTotal == 0) {
            [$ppp, $unitPrice] = $this->handleZeroStock(
                $historicalPrices,
                $item->Fecha,
                $internalCost
            );
        }

        return [$newTotal, $ppp, $unitPrice];
    }


    private function handleZeroStock($historicalPrices, $date, float $internalCost): array
    {
        if ($historicalPrices->isNotEmpty()) {
            $aux = $historicalPrices
                ->where('Fecha', '<=', $date)
                ->sortByDesc('Fecha')
                ->first();

            if ($aux) {
                $ppp = $aux->CostoInterno ?? $internalCost;
                $unitPrice = $aux->CostoInterno ?? $internalCost;
                return [$ppp, $unitPrice];
            }
        }

        return [$internalCost, $internalCost];
    }

    private function isInitialState(float $quantity, float $total, float $ppp): bool
    {
        return $quantity == 0 && $total == 0 && $ppp == 0;
    }

    private function calculateNewStockTotal(Kardex $item, float $currentTotal): float
    {
        if (MoveType::Purchase->equals($item->TipoMovimiento) ||
            MoveType::Receipt->equals($item->TipoMovimiento)) {
            return $currentTotal + $item->Cantidad;
        }

        return $item->Cantidad;
    }

    private function calculateNewPPP(
        float  $currentTotal,
        float  $currentPPP,
        Kardex $item,
        float  $newTotal,
        int    $decimal
    ): float
    {
        if ($currentTotal > 0) {
            return round(
                (($currentTotal * $currentPPP) + ($item->Cantidad * $item->PrecioUnitario)) / $newTotal,
                $decimal
            );
        }

        return round($item->PrecioUnitario, $decimal);
    }

    private function getDocumentIdFromModel(Receipt|Purchase|null $model): ?int
    {
        if ($model === null) {
            return null;
        }

        return $model instanceof Receipt ? $model->IDComprobante : $model->IDCompra;
    }
}
