<?php

namespace App\Repositories\Mssql;

use App\Models\SaleOrderDetail;

class SaleOrderDetailRepository
{
    public function getBySaleOrderId(int $saleOrderId): \Illuminate\Database\Eloquent\Collection|array
    {
        return SaleOrderDetail::where('IDOrdenVenta', $saleOrderId)->get();
    }
}
