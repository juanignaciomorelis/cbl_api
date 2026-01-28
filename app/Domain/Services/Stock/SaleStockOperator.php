<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\SalesStockOperatorInterface;
use App\Enums\ReceiptTypeEnum;
use App\Models\Concept;
use App\Repositories\Mssql\ReceiptDetailRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\StockConceptRepository;

class SaleStockOperator implements SalesStockOperatorInterface
{
    private StockConceptRepository $stockConceptRepository;
    private ReceiptDetailRepository $receiptDetailRepository;
    private ReceiptRepository $receiptRepository;

    public function __construct(
        StockConceptRepository $stockConceptRepository = null,
        ReceiptDetailRepository $receiptDetailRepository = null,
        ReceiptRepository $receiptRepository = null
    )
    {
        $this->stockConceptRepository = $stockConceptRepository ?? resolve(StockConceptRepository::class);
        $this->receiptDetailRepository = $receiptDetailRepository ?? resolve(ReceiptDetailRepository::class);
        $this->receiptRepository = $receiptRepository ?? resolve(ReceiptRepository::class);
    }

    /**
     * @inheritDoc
     */
    public function getOperator($model, bool $add = true): string
    {
        if (is_a($model, Concept::class)) {
            return $add ? self::OPERATOR_ADD : self::OPERATOR_SUBTRACT;
        }

        if ($add) {
            return ReceiptTypeEnum::isCreditNote($model->Tipo) ? self::OPERATOR_ADD : self::OPERATOR_SUBTRACT;
        }

        return ReceiptTypeEnum::isCreditNote($model->Tipo) ? self::OPERATOR_SUBTRACT : self::OPERATOR_ADD;
    }

    /**
     * @inheritDoc
     */
    public function validateStockAvailability(?int $receiptId, ?int $inventoryId, array $items, bool $sellWithoutStock): array
    {
        if ($sellWithoutStock) {
            return [];
        }

        $productsWithoutStock = [];
        foreach ($this->groupItemsByConceptId($items) as $item) {
            // Validamos stock para combos y productos simples
            $this->processItemStock($inventoryId, $receiptId, $item, $productsWithoutStock);
        }

        return $productsWithoutStock;
    }

    private function processItemStock(int $inventoryId, ?int $receiptId, array $item, array &$productsWithoutStock): void
    {
        // Si es un producto simple (tipo P), verificamos directamente
        if ($this->isComboProduct($item['conceptId'], $item['type'])) {
            $this->addProductStock($inventoryId, $receiptId, $item, $productsWithoutStock);
            return;
        }

        // Si es un combo, procesamos todos los items en batch
        if (!empty($item['combo'])) {
            $this->processComboItemsBatch($inventoryId, $receiptId, $item, $productsWithoutStock);
        }
    }

    /**
     * Procesa todos los items de un combo en batch para reducir queries.
     * En lugar de hacer 3 queries por cada item del combo, hace 2-3 queries en total.
     */
    private function processComboItemsBatch(int $inventoryId, ?int $receiptId, array $item, array &$productsWithoutStock): void
    {
        // Filtrar solo items válidos del combo (tipo P)
        $validComboItems = array_filter($item['combo'], fn($comboItem) =>
            $this->isComboProduct($comboItem['conceptId'] ?? null, $comboItem['type'] ?? null)
        );

        if (empty($validComboItems)) {
            return;
        }

        // Obtener todos los conceptIds del combo
        $conceptIds = array_column($validComboItems, 'conceptId');

        // UNA sola query para obtener todos los stocks
        $stocks = $this->stockConceptRepository->getStockByConceptIds($inventoryId, $conceptIds);

        // Obtener datos del receipt solo si es necesario (actualización)
        $previousQuantities = [];
        $previousInventoryId = null;
        if (!empty($receiptId)) {
            // UNA sola query para obtener cantidades previas
            $previousQuantities = $this->receiptDetailRepository->getPreviousQuantitiesByConceptIds($conceptIds, $receiptId);
            // UNA sola query para obtener el inventario previo
            $previousInventoryId = $this->receiptRepository->getInventoryIdByReceiptId($receiptId);
        }

        // Procesar cada item en memoria (sin queries adicionales)
        foreach ($validComboItems as $comboItem) {
            $conceptId = $comboItem['conceptId'];
            $quantity = $comboItem['quantity'] * $item['quantity'];
            $fromSaleOrder = $comboItem['fromSaleOrder'] ?? $item['fromSaleOrder'] ?? false;

            $stockData = $stocks->get($conceptId);
            $stockTotal = $stockData?->Stock ?? 0;
            $reserva = $stockData?->Reserva ?? 0;

            // Si viene de orden de venta, el stock disponible es Stock (sin restar reserva)
            $availableStock = $fromSaleOrder ? $stockTotal : $stockTotal - $reserva;
            $actualStockDelta = $availableStock - $quantity;

            // Ajustar si es una actualización y el inventario es el mismo
            if (!empty($receiptId) && $inventoryId === $previousInventoryId) {
                $previousQty = $previousQuantities[$conceptId] ?? 0;
                $actualStockDelta = ($availableStock + $previousQty) - $quantity;
            }

            if ($actualStockDelta < 0) {
                $productsWithoutStock[] = $comboItem['concept'];
            }
        }
    }

    private function addProductStock(?int $inventoryId, ?int $receiptId, array $item, array &$productsWithoutStock): void
    {
        if (empty($item['conceptId']) || empty($item['quantity']) || empty($item['concept']) || empty($item['type'])) {
            return;
        }
        $fromSaleOrder = $item['fromSaleOrder'] ?? false;
        $productStock = $this->checkProductStock(
            $inventoryId,
            $item['conceptId'],
            $receiptId,
            $item['quantity'],
            $item['concept'],
            $fromSaleOrder
        );

        if ($productStock) {
            $productsWithoutStock[] = $productStock;
        }
    }

    private function isComboProduct(?int $conceptId, ?string $type): bool
    {
        return !empty($conceptId) && !empty($type) && $type === 'P';
    }

    private function checkProductStock(?int $inventoryId, int $conceptId, ?int $receiptId, float $quantity, string $conceptCode, bool $fromSaleOrder = false): ?string
    {
        $stockConcept = $this->stockConceptRepository->getStock($inventoryId, $conceptId);
        $reserva = $stockConcept?->Reserva ?? 0;
        $stockTotal = $stockConcept?->Stock ?? 0;

        // Si viene de orden de venta, el stock disponible es Stock (sin restar reserva)
        // porque la reserva ya fue hecha para esta orden de venta
        $availableStock = $fromSaleOrder
            ? $stockTotal
            : $stockTotal - $reserva;

        $actualStockDelta = $availableStock - $quantity;
        if (!empty($receiptId)) {
            $previousQuantity = $this->receiptDetailRepository->getPreviousQuantity($conceptId, $receiptId) ?? 0;
            $previousInventoryId = $this->receiptRepository->getReceiptsById($receiptId)?->IDInventario ?? null;
            if ($inventoryId === $previousInventoryId) {
                $actualStockDelta = ($availableStock + $previousQuantity) - $quantity;
            }
        }

        if ($actualStockDelta < 0) {
            return $conceptCode;
        }

        return null;
    }

    private function groupItemsByConceptId(array $items): array
    {
        //$transformedItems = $this->transformOrKeepItems($items);

        return collect($items)
            ->groupBy('conceptId')
            ->map(function ($group) {
                return [
                    'conceptId' => $group->first()['conceptId'],
                    'quantity' => $group->sum('quantity'),
                    'concept' => $group->first()['concept'],
                    'type' => $group->first()['type'],
                    'combo' => $group->first()['combo'] ?? [],
                    'fromSaleOrder' => $group->first()['fromSaleOrder'] ?? false
                ];
            })
            ->values()
            ->toArray();
    }

    private function transformOrKeepItems(array $items): array
    {
        return collect($items)
            ->map(function ($item) {
                if (isset($item['conceptId'], $item['quantity'], $item['concept'], $item['type'])) {
                    return $item;
                }

                return [
                    'conceptId' => $item['IDConcepto'] ?? null,
                    'quantity' => $item['Cantidad'] ?? null,
                    'concept' => $item['Concepto'] ?? $item['Codigo'] ?? null,
                    'type' => $item['Tipo'] ?? null,
                    'combo' => isset($item['combo']) ? $this->transformOrKeepItems($item['combo']) : [],
                    'fromSaleOrder' => $item['fromSaleOrder'] ?? false,
                ];
            })
            ->toArray();
    }

}
