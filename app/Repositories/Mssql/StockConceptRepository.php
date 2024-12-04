<?php

namespace App\Repositories\Mssql;

use App\Models\StockConcept;
use Illuminate\Database\Eloquent\Model;

class StockConceptRepository
{
    /**
     * Retrieve a stock concept from the database.
     *
     * @param int $inventoryId The ID of the inventory.
     * @param int $conceptId The ID of the concept.
     * @return \Illuminate\Database\Eloquent\Model|null The stock concept model, or null if not found.
     */
    public function getStock(int $inventoryId, int $conceptId): ?Model
    {
        return StockConcept::query()->where([
            'IDInventario' => $inventoryId,
            'IDConcepto' => $conceptId,
        ])
            ->whereRelation('inventory', 'Activo', true)
            ->first();
    }
}