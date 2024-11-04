<?php

namespace App\Repositories\Mssql;

use App\Models\CollectionPaymentMethod;
use Illuminate\Database\Eloquent\Builder;

class CollectionPaymentMethodRepository
{
    public function getAll(int $invoiceId, int $userId): \Illuminate\Database\Eloquent\Collection|array
    {
        return CollectionPaymentMethod::with(['collection.salesPoint'])
            ->where('IDComprobante', $invoiceId)
            ->whereHas('collection', function (Builder $query) use ($userId) {
                $query->where('IDUsuario', $userId);
            })
            ->get();
    }
}