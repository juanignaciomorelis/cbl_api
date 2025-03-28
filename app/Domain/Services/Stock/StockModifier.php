<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\StockModifierInterface;
use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Enums\AffectedTypeEnum;
use App\Models\Compras;
use App\Models\MasterModel;
use App\Models\Receipt;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Redis\OpnRedis;
use Illuminate\Support\Facades\DB;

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
                'originInventoryId' => $inventoryId,
                'destinationInventoryId' => null,
                'conceptId' => is_array($detail) ? $detail['IDConcepto'] : $detail->IDConcepto,
                'quantity' => is_array($detail) ? $detail['Cantidad'] : $detail->Cantidad,
                'name' => $concept->Nombre,
                'code' => $concept->Codigo,
                'affectedStockType' => AffectedTypeEnum::STOCK,
                'originOperator' => $operator,
                'destinationOperator' => null,
            ];
        }

        return [];
    }

    protected function generatePayloadCombos(int $inventoryId, $receiptDetail, $concept, $operator): array
    {
        $payloadCombos = [];
        if ($concept->Tipo == 'C' && $concept->combo->isNotEmpty()) {
            foreach ($concept->combo as $comboConcept) {
                if ($comboConcept->item->Tipo == 'P') {
                    $payloadCombos[] = [
                        'originInventoryId' => $inventoryId,
                        'destinationInventoryId' => null,
                        'conceptId' => $comboConcept->item->IDConcepto,
                        'quantity' => (is_array($receiptDetail) ? $receiptDetail['Cantidad'] : $receiptDetail->Cantidad) * $comboConcept->Cantidad,
                        'name' => $comboConcept->item->Nombre,
                        'code' => $comboConcept->item->Codigo,
                        'affectedStockType' => AffectedTypeEnum::STOCK,
                        'originOperator' => $operator,
                        'destinationOperator' => null,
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
        int    $userId,
        string $movementType,
        string $description,
        string $email,
        array  $concept,
        bool   $conceptChange,
               $model,
        bool   $isNew = true,
        bool   $salesOrderChange = false,
        bool   $isInventoryDestination = false,
    ): void
    {

        if ($conceptChange) {
            $configuredConcept = $this->factory->createConceptConfigurator()->configure($concept);
            list($inventoryId, $operator) = $this->getInventoryAndOperator($configuredConcept, $isInventoryDestination);

            $quantity = $this->determineQuantity($configuredConcept);
            $affectedStockType = $this->determineAffectedStockType($configuredConcept);

            $procedureParams = [
                $configuredConcept['conceptId'] ?? 0,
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

            $this->callStockProcedure($model, $procedureParams);

            $this->sendStockUpdateNotification($inventoryId, $configuredConcept['conceptId'] ?? 0, $isNew, $salesOrderChange);
        }
    }

    private function callStockProcedure($model, array $params): void
    {
        $query = "
BEGIN TRY
    EXEC dbo.ProcesarStockConceptos ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?;
END TRY
BEGIN CATCH
    SELECT 
        ERROR_NUMBER() AS ErrorNumber,
        ERROR_MESSAGE() AS ErrorMessage,
        ERROR_LINE() AS ErrorLine;
END CATCH
";

        try {
            $result = DB::select($query, $params);
            // Verifica si el resultado contiene errores.
            if (!empty($result[0]->ErrorNumber)) {
                dd("Error en SQL Server: " . $result[0]->ErrorMessage);
            }
            echo "Procedimiento ejecutado correctamente.";
        } catch (\Throwable $th) {
            dd($th);
        }

        /*try {
            DB::statement(self::PROCEDURE_CALL_QUERY, $params);
            //Transactions::runProcedure(self::PROCEDURE_CALL_QUERY, $params);
        } catch (\Throwable $th) {
            dd($th);
        }*/
    }

    private function getInventoryAndOperator(array $concept, bool $isInventoryDestination): array
    {
        $inventoryId = $concept['originInventoryId'] ?? null;
        $operator = $concept['originOperator'] ?? null;

        if ($isInventoryDestination) {
            $inventoryId = $concept['destinationInventory_id'] ?? null;
            $operator = $concept['destinationOperator'] ?? null;
        }

        return [$inventoryId, $operator];
    }

    private function determineQuantity(array $concept): string
    {
        return isset($concept['modificationType']) && $concept['modificationType'] === "M"
            ? number_format(abs($concept['enteredValue'] ?? 0), 2, '.', '')
            : number_format($concept['quantity'] ?? 0, 2, '.', '');
    }

    private function determineAffectedStockType(array $concept): string
    {
        return isset($concept['affectedStockType']) ? ($concept['affectedStockType'] === AffectedTypeEnum::STOCK ? 'S' : 'R') : 'null';
    }

    private function getDescription(array $concept, string $description): string
    {
        return isset($concept['modificationType']) && $concept['modificationType'] === "N"
            ? "Reemplazo Stock" : $description;
    }

    private function sendStockUpdateNotification(?int $inventory, ?int $conceptId, bool $isNew, bool $salesOrderChange): void
    {
        if ($this->shouldRecoverStock($inventory, $isNew, $salesOrderChange)) {
            resolve(OpnRedis::class)->notifyChange($conceptId);
        }
    }

    private function shouldRecoverStock(?int $inventoryId, bool $isNew, bool $salesOrderChange): bool
    {
        $hasSalesOrder = $inventoryId && $inventoryId > 0;

        return ($isNew && !$hasSalesOrder) || ($hasSalesOrder && !$salesOrderChange);
    }
}