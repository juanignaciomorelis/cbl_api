<?php

namespace App\Domain\Services\Stock\Contracts;

use App\Models\Receipt;

interface SalesStockOperatorInterface extends StockOperatorInterface
{
    /**
     * Validate if the stock is enough to sell the receipt
     *
     * @param int|null $receiptId
     * @param int $inventoryId
     * @param array $items
     * @param bool $sellWithoutStock
     * @return array
     */
    public function validateStockAvailability(?int $receiptId, int $inventoryId, array $items, bool $sellWithoutStock): array;
}