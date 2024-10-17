<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\StockModifierInterface;
use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Enums\AffectedTypeEnum;
use App\Models\Compras;
use App\Models\MasterModel;
use App\Models\Receipt;
use App\Providers\Addons\Facades\Transactions;

abstract class StockModifier implements StockModifierInterface
{
    private const PROCEDURE_CALL_QUERY = "exec dbo.ProcesarStockConceptos ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?";

    public function __construct(protected readonly StockServiceFactoryInterface $factory)
    {
    }

    protected function generatePayloadConcept(int $inventoryId, $detail, $concept, $operator): array
    {
        if ($concept->Tipo == 'P') {
            return [
                'origin_inventory_id' => $inventoryId,
                'destination_inventory_id' => null,
                'concept_id' => is_array($detail) ? $detail['IDConcepto'] : $detail->IDConcepto,
                'quantity' => is_array($detail) ? $detail['Cantidad'] : $detail->Cantidad,
                'name' => $concept->Nombre,
                'code' => $concept->Codigo,
                'affected_stock_type' => AffectedTypeEnum::STOCK,
                'origin_operator' => $operator,
                'destination_operator' => null,
            ];
        }

        return [];
    }

    protected function generatePayloadCombos(int $inventoryId, $receiptDetail, $concept, $operator): array
    {
        $payloadCombos = [];

        if ($concept->Tipo == 'C' && $concept->combo->isNotEmpty()) {
            foreach ($concept->combo as $comboConcept) {
                if ($comboConcept->concept->Tipo == 'P') {
                    $payloadCombos[] = [
                        'origin_inventory_id' => $inventoryId,
                        'destination_inventory_id' => null,
                        'concept_id' => $comboConcept->concept->IDConcepto,
                        'quantity' => (is_array($receiptDetail) ? $receiptDetail['Cantidad'] : $receiptDetail->Cantidad) * $comboConcept->Cantidad,
                        'name' => $comboConcept->concept->Nombre,
                        'code' => $comboConcept->concept->Codigo,
                        'affected_stock_type' => AffectedTypeEnum::STOCK,
                        'origin_operator' => $operator,
                        'destination_operator' => null,
                    ];
                }
            }
        }

        return $payloadCombos;
    }

    /**
     * @throws \Throwable
     */
    protected function operateStock(
        int $userId,
        string $movementType,
        string $description,
        string $email,
        array $concept,
        bool $conceptChange,
        MasterModel $model,
        bool $isNew = true,
        bool $salesOrderChange = false,
        bool $isInventoryDestination = false
    ): void
    {
        if ($conceptChange) {
            $configuredConcept = $this->factory->createConceptConfigurator()->configure($concept);
            list($inventoryId, $operator) = $this->getInventoryAndOperator($configuredConcept, $isInventoryDestination);

            $quantity = $this->determineQuantity($configuredConcept);
            $affectedStockType = $this->determineAffectedStockType($configuredConcept);
            $procedureParams = [
                $configuredConcept['concept_id'] ?? 0,
                $inventoryId,
                $quantity,
                $operator,
                $affectedStockType,
                $userId,
                $movementType,
                is_a($model, Receipt::class) ? $model->IDComprobante : null,
                is_a($model, Compras::class) ? $model->IDCompra : null,
                $this->getDescription($configuredConcept, $description),
                $email
            ];

            $this->callStockProcedure($procedureParams);

            $this->sendStockUpdateNotification($inventoryId, $isNew, $salesOrderChange);

            //$this->sendStockUpdateNotification($notifierIntegration);
        }
    }

    private function callStockProcedure(array $params): void
    {
        Transactions::runProcedure(self::PROCEDURE_CALL_QUERY, $params);
    }

    private function getInventoryAndOperator(array $concept, bool $isInventoryDestination): array
    {
        $inventoryId = $concept['origin_inventory_id'] ?? null;
        $operator = $concept['origin_operator'] ?? null;

        if ($isInventoryDestination) {
            $inventoryId = $concept['destination_inventory_id'] ?? null;
            $operator = $concept['destination_operator'] ?? null;
        }

        return [$inventoryId, $operator];
    }

    private function determineQuantity(array $concept): string
    {
        return isset($concept['modification_type']) && $concept['modification_type'] === "M"
            ? number_format(abs($concept['entered_value'] ?? 0), 2, '.', '')
            : number_format($concept['quantity'] ?? 0, 2, '.', '');
    }

    private function determineAffectedStockType(array $concept): string
    {
        return isset($concept['affected_stock_type']) ? ($concept['affected_stock_type'] === AffectedTypeEnum::STOCK ? 'S' : 'R') : 'null';
    }

    private function getDescription(array $concept, string $description): string
    {
        return isset($concept['modification_type']) && $concept['modification_type'] === "N"
            ? "Reemplazo Stock" : $description;
    }

    private function sendStockUpdateNotification(?int $inventoryId, bool $isNew, bool $salesOrderChange): void
    {
        /*if ($this->shouldRecoverStock($inventoryId, $isNew, $salesOrderChange)) {
            //$this->notifier->sendStockUpdateNotification($notifierConcepts);
        }*/
    }

    private function shouldRecoverStock(?int $inventoryId, bool $isNew, bool $salesOrderChange): bool
    {
        $hasSalesOrder = $inventoryId && $inventoryId > 0;

        return ($isNew && !$hasSalesOrder) || ($hasSalesOrder && !$salesOrderChange);
    }
}