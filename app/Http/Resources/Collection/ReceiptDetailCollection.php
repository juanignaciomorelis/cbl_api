<?php

namespace App\Http\Resources\Collection;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ReceiptDetailCollection extends ResourceCollection
{
    private const ROUND_NUMBER = 2;

    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $data = [];
        foreach ($this->collection as $item) {
            $data[] = [
                'receiptDetailId' => $item->IDDetalle,
                'receiptId' => $item->IDComprobante,
                'description' => $item->Concepto,
                'total' => (int) $item->Cantidad,
                'unitPrice' => $item->PrecioUnitario,
                'iva' => $item->Iva,
                'bonus' => $item->Bonificacion,
                'conceptId' => $item->IDConcepto,
                'accountPlanId' => $item->IDPlanDeCuenta,
                'currencyId' => $item->IDMoneda,
                'categoryId' => $item->IDCategoria,
                'subscriptionId' => $item->IDAbono,
            ];
        }

        return $data;
    }
}
