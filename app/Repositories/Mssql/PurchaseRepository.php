<?php

namespace App\Repositories\Mssql;

use App\Models\Compras;

class PurchaseRepository
{
    /**
     * Get all purchases
     *
     * @return Compras[]|\Illuminate\Database\Eloquent\Collection
     */
    public function getById(int $id): \Illuminate\Database\Eloquent\Collection|array
    {
        return Compras::find($id);
    }
}