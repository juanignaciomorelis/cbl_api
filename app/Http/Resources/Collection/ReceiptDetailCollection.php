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
                'unitPrice' => number_format($item->PrecioUnitario, self::ROUND_NUMBER, '.', ''),
                'iva' => number_format($item->Iva, self::ROUND_NUMBER, '.', ''),
                'bonus' => number_format($item->Bonificacion, self::ROUND_NUMBER, '.', ''),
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
