<?php

namespace App\Repositories\Mssql;

use App\Models\CollectionPaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CollectionPaymentMethodRepository
{
    /**
     * Retrieves all collection payment methods associated with a specific invoice and user.
     *
     * @param int $invoiceId The ID of the invoice to filter the payment methods by.
     * @param int $userId The ID of the user to filter the payment methods by.
     * @return \Illuminate\Database\Eloquent\Collection|array A collection or array of payment methods matching the criteria.
     */
    public function getAll(int $invoiceId, int $userId): \Illuminate\Database\Eloquent\Collection|array
    {
        return CollectionPaymentMethod::with(['collection.salesPoint'])
            ->where('IDNotaCredito', $invoiceId)
            ->whereHas('collection', function (Builder $query) use ($userId) {
                $query->where('IDUsuario', $userId);
            })
            ->get();
    }

    /**
     * Checks if a payment method exists for a given detail ID.
     *
     * @param mixed $detailId The ID of the detail to check the payment method for.
     * @return bool True if a payment method exists for the specified detail ID, false otherwise.
     */
    public function existsPaymentMethodForDetail($detailId): bool
    {
        return CollectionPaymentMethod::where('IDPagoACuenta', $detailId)->exists();
    }

    /**
     * Retrieves payment methods associated with a specific credit note.
     *
     * @param mixed $receiptId The ID of the credit note to filter the payment methods by.
     * @return Collection A collection of payment methods matching the specified credit note ID.
     */
    public function getPaymentMethodWithCreditNote($receiptId): Collection
    {
        return CollectionPaymentMethod::where('IDNotaCredito', $receiptId)->get();
    }
}
