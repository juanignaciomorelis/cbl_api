<?php

namespace App\Repositories\Mssql;

use App\Models\CollectionDetail;
use Illuminate\Database\Eloquent\Builder;

class CollectionDetailRepository
{
    /**
     * Get the total amount collected for a given receipt ID.
     *
     * @param int $receiptId The ID of the receipt.
     * @return float The total amount collected.
     */
    public function getTotalCollected(int $receiptId): float
    {
        $total = CollectionDetail::where('IDComprobante', $receiptId)
            ->pluck('Importe')
            ->sum();

        return $total ?? 0;
    }

    /**
     * Check if the invoice has associated charges
     *
     * @param int $invoiceId
     * @return bool $hasCharges
     */
    public function hasAssociatedCharges(int $invoiceId): bool
    {
        return CollectionDetail::where('IDComprobante', $invoiceId)->exists();
    }

    public function getAll(int $invoiceId, int $userId): \Illuminate\Database\Eloquent\Collection|array
    {
        return CollectionDetail::with(['collection.salesPoint'])
        ->where('IDComprobante', $invoiceId)
            ->whereHas('collection', function (Builder $query) use ($userId) {
                $query->where('IDUsuario', $userId);
            })
            ->get();
    }

    public function deleteByCollectionId(int $collectionId): void
    {
        CollectionDetail::where('IDCobranza', $collectionId)->delete();
    }
}
