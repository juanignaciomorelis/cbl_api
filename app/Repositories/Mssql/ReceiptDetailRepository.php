<?php

namespace App\Repositories\Mssql;

use App\Models\ReceiptDetail;

class ReceiptDetailRepository
{

    public function getPreviousQuantity(int $conceptId, ?int $receiptId): ?float
    {
        if (empty($receiptId)) {
            return null;
        }

        return ReceiptDetail::query()
            ->where('IDConcepto', $conceptId)
            ->where('IDComprobante', $receiptId)
            ->value('Cantidad');
    }

    public function updateReceiptDetailsAccountPlan(int $receiptId, ?string $accountPlan): void
    {
        if (empty($accountPlan)) {
            return;
        }
        $accountPlanId = explode(',', $accountPlan)[0];
        ReceiptDetail::whereNull('IDPlanDeCuenta')
            ->where('IDComprobante', $receiptId)
            ->update(['IDPlanDeCuenta' => $accountPlanId]);
    }

    /**
     * Get previous quantities for multiple concepts in a single query.
     *
     * @param array $conceptIds Array of concept IDs.
     * @param int $receiptId The receipt ID.
     * @return array Array keyed by concept ID with quantity as value.
     */
    public function getPreviousQuantitiesByConceptIds(array $conceptIds, int $receiptId): array
    {
        if (empty($conceptIds) || empty($receiptId)) {
            return [];
        }

        return ReceiptDetail::query()
            ->where('IDComprobante', $receiptId)
            ->whereIn('IDConcepto', $conceptIds)
            ->get()
            ->pluck('Cantidad', 'IDConcepto')
            ->toArray();
    }
}
