<?php

namespace App\Repositories\Mssql;

use App\Models\CollectionDetail;

class CollectionDetailRepository
{
    /**
     * Get the total amount collected for a given receipt ID.
     *
     * @param int $receiptId The ID of the receipt.
     * @return float The total amount collected.
     */
    public static function getTotalCollected(int $receiptId): float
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
    public static function hasAssociatedCharges(int $invoiceId): bool
    {
        return CollectionDetail::where('IDComprobante', $invoiceId)->exists();
    }
}