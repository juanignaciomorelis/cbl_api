<?php

namespace App\Repositories\Mssql;

use App\Models\Purchase;

class PurchaseRepository
{
    /**
     * @param int $id
     * @return Purchase|null
     */
    public function getById(int $id): ?Purchase
    {
        return Purchase::find($id);
    }
}
