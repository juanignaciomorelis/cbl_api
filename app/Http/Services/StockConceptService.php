<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Repositories\Mssql\StockConceptRepository;

class StockConceptService
{
    public function __construct(private StockConceptRepository $stockConceptRepository)
    {
    }

    /**
     * Retrieves the stock for a specific inventory and concept.
     *
     * @param int $inventoryId
     * @param int $conceptId
     * @return float
     * @throws \Throwable
     */
    public function getStock(int $inventoryId, int $conceptId): float
    {
        $stock = $this->stockConceptRepository->getStock($inventoryId, $conceptId);

        $this->validateStockLevels($stock);

        return $stock->Stock - $stock->Reserva;
    }

    /**
     * Validate the stock levels
     *
     * @param $stock
     *
     * @throws \Throwable
     */
    private function validateStockLevels($stock): void
    {
        throw_if(empty($stock), ContabiliumException::class, 'Stock not found');
        throw_if($stock->Stock < $stock->Reserva, ContabiliumException::class, 'Stock not available');
    }
}