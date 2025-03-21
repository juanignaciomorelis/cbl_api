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

    public function getPreviousQuantity(int $conceptId, ?int $receiptId): ?int
    {
        return ReceiptDetail::query()
            ->where('IDConcepto', $conceptId)
            ->where('IDComprobante', $receiptId)
            ->value('Cantidad');
    }

    private function formatReceiptDetails(ReceiptDetail $receiptDetails)
    {
        return $receiptDetails->with('conceptModel.combo')
            ->whereRelation('conceptModel', 'Tipo', '!=', 'S')
            ->get()
            ->map(function ($group) {
                $concept = $group->first()->conceptModel()->first();
                return [
                    'conceptId' => $group->first()->IDConcepto,
                    'quantity' => $group->sum('Cantidad'),
                    'concept' => $concept->Codigo,
                    'type' => $concept->Tipo,
                    'combo' => $concept?->combo,
                ];
            });
    }

}
