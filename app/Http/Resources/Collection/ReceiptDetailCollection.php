<?php

namespace App\Http\Resources\Collection;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ReceiptDetailCollection extends ResourceCollection
{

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
                'code' => $item->conceptModel?->Codigo ?? null,
                'description' => $item->Concepto,
                'quantity' => (float) $item->Cantidad,
                'unitPrice' => (float) $item->PrecioUnitario,
                'iva' => (float) $item->Iva,
                'bonus' => (float) $item->Bonificacion,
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
