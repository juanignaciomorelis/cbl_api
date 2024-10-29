<?php

namespace App\Repositories\Mssql;

use App\Models\ReceiptDetail;

class ReceiptDetailRepository
{

    /**
     * Create a new receipt detail
     *
     * @param array $payload
     * @param int|null $id
     * @return void
     */
    public function saveOrUpdate(array $payload, ?int $id = null): void
    {
        ReceiptDetail::updateOrCreate(
            ['id' => $id],
            $payload
        );
    }

    public function getPreviousQuantity(int $conceptId, int $receiptId): int
    {
        return ReceiptDetail::query()
            ->where('IDConcepto', $conceptId)
            ->where('IDComprobante', $receiptId)
            ->value('Cantidad');
    }
}
