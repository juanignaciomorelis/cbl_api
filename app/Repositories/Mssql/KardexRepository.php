<?php

namespace App\Repositories\Mssql;

use App\Enums\MoveType;
use App\Enums\ReceiptTypeEnum;
use App\Models\Concept;
use App\Models\Kardex;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\Calculations\KardexPriceCalculator;
use App\Traits\CrudTrait;
use DateTime;

class KardexRepository
{

    use CrudTrait;

    public function __construct(
        private readonly PriceHistoricalRepository $historicalRepository,
        private readonly KardexPriceCalculator     $kardexPriceService,
        private readonly ReceiptRepository         $receiptRepository,
        private readonly PurchaseRepository        $purchaseRepository,
        private readonly ConceptsRepository        $conceptsRepository,
    )
    {
    }

    public function saveKardex(
        Concept  $concept,
        MoveType $moveType,
        ?int     $userId = null,
        ?float   $quantity = 0,
        ?int     $receiptId = null,
        int      $quantityDecimals = 2
    ): void
    {
        if (MoveType::Booking->equals($moveType)) {
            return;
        }

        $date = now();

        // Procesamiento de fechas y ajuste de cantidad según el tipo de movimiento
        list($date, $quantity) = $this->processMoveTypeSpecifics($moveType, $receiptId, $quantity, $date);

        // Cálculo del precio promedio ponderado
        $stockGlobal = $this->getTotalStock($concept);
        $ppp = $this->kardexPriceService->calculateWeightedAveragePrice($concept, $moveType, $quantity, $stockGlobal, $quantityDecimals);

        // Preparación de payload según el tipo de movimiento
        $payload = $this->prepareKardexPayload(
            $concept,
            $moveType,
            $date,
            $userId,
            $receiptId,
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
            ->where('Fecha', '>=', $date->toDateTimeString())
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

    public function deleteKardex(int $receiptId): void
    {
        Kardex::with('concept')->where('IDComprobante', $receiptId)->delete();
    }

    //--------------- Save Kardex ----------------

    private function getTotalStock($concept)
    {
        return resolve(ConceptsStockRepository::class)->getTotalStock($concept)['stock'];
    }

    private function processMoveTypeSpecifics(MoveType $moveType, ?int $receiptId, float $quantity, $date): array
    {
        if (MoveType::Purchase->equals($moveType) && $receiptId) {
            $purchase = $this->purchaseRepository->getById($receiptId);
            if ($purchase) {
                $date = $purchase->FechaEmision;
                if (ReceiptTypeEnum::isCreditNote($purchase->Tipo)) {
                    $quantity = -$quantity;
                }
            }
        } elseif (MoveType::Receipt->equals($moveType) && $receiptId) {
            $receipt = $this->receiptRepository->getReceiptsById($receiptId);
            if ($receipt) {
                $date = $receipt->FechaComprobante;
                if (!ReceiptTypeEnum::isCreditNote($receipt->TipoComprobante)) {
                    $quantity = -$quantity;
                }
            }
        }

        return [$date, $quantity];
    }

    private function prepareKardexPayload(
        Concept  $concept,
        MoveType $moveType,
                 $date,
        ?int     $userId,
        ?int     $receiptId,
        float    $quantity,
        float    $stockGlobal,
        float    $ppp
    ): array
    {
        $userId = $userId ?? JWTAuth::id();

        if (MoveType::ACT->equals($moveType)) {
            return [
                'Fecha' => $date,
                'IDUsuario' => $userId,
                'IDConcepto' => $concept->IDConcepto,
                'TipoMovimiento' => $moveType->value,
                'IDComprobante' => $receiptId,
                'Cantidad' => $quantity,
                'StockGlobal' => $stockGlobal,
                'PrecioUnitario' => $concept->CostoInterno,
                'PPP' => $ppp
            ];
        } else {
            return [
                'Fecha' => $date,
                'IDUsuario' => $userId,
                'IDConcepto' => $concept->IDConcepto,
                'TipoMovimiento' => $moveType->value,
                'IDComprobante' => $receiptId,
                'Cantidad' => $quantity,
                'StockGlobal' => $stockGlobal,
                'PrecioUnitario' => MoveType::Purchase->equals($moveType) ? (($quantity > 0) ? $concept->CostoInterno : $ppp) : $ppp,
                'PPP' => ($stockGlobal == 0 ? $concept->CostoInterno : $ppp)
            ];
        }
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
        Kardex $item,
        float  $quantity,
        float  $total,
        float  $ppp,
               $historicalPrices,
        float  $internalCost,
        int    $decimal
    ): array
    {
        $unitPrice = $ppp;

        // Si estamos en estado inicial, usamos los valores del ítem actual
        if ($this->isInitialState($quantity, $total, $ppp)) {
            return [$item->StockGlobal, $item->PPP, $item->PPP];
        }

        // Cálculo según el tipo de movimiento
        if (MoveType::Purchase->equals($item->TipoMovimiento)) {
            $auxTot = $total + $item->Cantidad;
            if ($item->Cantidad > 0) {
                $ppp = $total > 0
                    ? round((($total * $ppp) + ($item->Cantidad * $item->PrecioUnitario) / $auxTot), $decimal)
                    : round($item->PrecioUnitario, $decimal);
                $unitPrice = $item->PrecioUnitario;
            }
        } elseif (MoveType::Receipt->equals($item->TipoMovimiento)) {
            $auxTot = $total + $item->Cantidad;
        } else {
            $auxTot = $item->Cantidad;
        }

        $total = $auxTot;

        // Manejo de stock en cero
        if ($total == 0) {
            list($ppp, $unitPrice) = $this->handleZeroStock(
                $historicalPrices,
                $item->Fecha,
                $internalCost
            );
        }

        return [$total, $ppp, $unitPrice];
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
}
