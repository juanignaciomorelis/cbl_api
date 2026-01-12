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
    public function validateStockAvailability(?int $receiptId, int $inventoryId, array $items, bool $sellWithoutStock): array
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
        // Si es un producto combo, verificamos directamente
        if ($this->isComboProduct($item['conceptId'], $item['type'])) {
            $this->addProductStock($inventoryId, $receiptId, $item, $productsWithoutStock);
        } else {
            // Si tiene combinaciones (items dentro de `combo`), procesamos cada uno
            foreach ($item['combo'] as $comboItem) {
                if ($this->isComboProduct($comboItem['conceptId'], $comboItem['type'])) {
                    $comboItem['quantity'] *= $item['quantity']; // Ajustamos cantidad del combo
                    // Aseguramos que el flag fromSaleOrder se propague a items de combo
                    if (isset($item['fromSaleOrder']) && !isset($comboItem['fromSaleOrder'])) {
                        $comboItem['fromSaleOrder'] = $item['fromSaleOrder'];
                    }
                    $this->addProductStock($inventoryId, $receiptId, $comboItem, $productsWithoutStock);
                }
            }
        }
    }

    private function addProductStock(int $inventoryId, ?int $receiptId, array $item, array &$productsWithoutStock): void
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
        $availableStock = $stockConcept ? $stockConcept->Stock - $stockConcept->Reserva : 0;
        $previousQuantity = $this->receiptDetailRepository->getPreviousQuantity($conceptId, $receiptId) ?? 0;

        $previousInventoryId = $this->receiptRepository->getReceiptsById($receiptId)?->IDInventario ?? null;
        $actualStockDelta = !empty($receiptId) && $inventoryId === $previousInventoryId
            ? ($availableStock + $previousQuantity) - $quantity
            : $availableStock - $quantity;

        if ($actualStockDelta < 0) {
            if ($fromSaleOrder) {
                // Si proviene de orden de venta, permitimos consumir hasta la Reserva
                $reserva = $stockConcept?->Reserva ?? 0;
                if ($quantity > $reserva) {
                    return $conceptCode;
                }
                return null;
            }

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
