<?php

namespace App\Http\Controllers;

use App\Http\Services\StockConceptService;

class StockConceptController extends Controller
{
    public function __construct(private StockConceptService $stockConceptService)
    {
    }

    /**
     * Retrieves the stock for a specific inventory and concept.
     *
     * @param int $inventoryId The ID of the inventory.
     * @param int $conceptId The ID of the concept.
     * @return \Illuminate\Http\JsonResponse The JSON response containing the stock information.
     * @throws \Throwable
     */
    public function getStock(int $inventoryId, int $conceptId): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'stock' => $this->stockConceptService->getStock($inventoryId, $conceptId)
        ]);
    }
}
