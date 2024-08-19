<?php

namespace App\Repositories\Mssql;

use App\Models\PurchaseOrder;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\DocumentNumberTrait;

class PurchaseOrderRepository
{
    use DocumentNumberTrait;

    public function getAll($queryParams)
    {
        $query = PurchaseOrder::with([
            'user',
            'currency',
            'currency.currencybase',
            'supplier'
        ]);
        if (($queryParams['status'] ?? null)) {
            $query->where('Estado', 'like', "%{$queryParams['status']}%");
        }

        if ($queryParams['fromDate'] ?? null) {
            $query->where('Fecha', '>=', $queryParams['fromDate']);
        }

        if ($queryParams['toDate'] ?? null) {
            $query->where('Fecha', '<=', $queryParams['toDate']);
        }

        if ($queryParams['number'] ?? null) {
            $query->where('NroOrden', '=', $queryParams['number']);
        }

        if ($queryParams['supplierId'] ?? null) {
            $query->where('IDProveedor', '=', $queryParams['supplierId']);
        }

        if ($queryParams['supplier'] ?? null) {
            $query->where(fn($q) => $q->orWhereHas('supplier',
                    fn($q) => $q->where('RazonSocial', 'like', "%{$queryParams['supplier']}%")
                        ->orWhere('NombreFantansia', 'like', "%{$queryParams['supplier']}%")
                )
            );
        }

        $query->orderBy('Fecha', 'DESC');
        $query->configQuery($queryParams);
        return $query;
    }

}