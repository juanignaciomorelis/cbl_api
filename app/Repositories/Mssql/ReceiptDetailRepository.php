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
}
