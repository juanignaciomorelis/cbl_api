<?php

namespace App\Repositories\Mssql;

use App\Models\StockConcept;

class StockConceptRepository
{
    /**
     * Retrieve a stock concept from the database.
     *
     * @param int $inventoryId The ID of the inventory.
     * @param int $conceptId The ID of the concept.
     * @return \Illuminate\Database\Eloquent\Model|null The stock concept model, or null if not found.
     */
    public function getStock(int $inventoryId, int $conceptId): ?StockConcept
    {
        return StockConcept::query()->where([
            'IDInventario' => $inventoryId,
            'IDConcepto' => $conceptId,
        ])
            ->whereRelation('inventory', 'Activo', true)
            ->first();
    }

    /**
     * Retrieve stock concepts for multiple concept IDs in a single query.
     *
     * @param int $inventoryId The ID of the inventory.
     * @param array $conceptIds Array of concept IDs to retrieve.
     * @return \Illuminate\Support\Collection Collection keyed by IDConcepto.
     */
    public function getStockByConceptIds(int $inventoryId, array $conceptIds): \Illuminate\Support\Collection
    {
        if (empty($conceptIds)) {
            return collect();
        }

        return StockConcept::query()
            ->where('IDInventario', $inventoryId)
            ->whereIn('IDConcepto', $conceptIds)
            ->whereRelation('inventory', 'Activo', true)
            ->get()
            ->keyBy('IDConcepto');
    }
}
