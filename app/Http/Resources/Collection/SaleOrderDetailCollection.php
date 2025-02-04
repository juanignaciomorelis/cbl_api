<?php

namespace App\Http\Resources\Collection;

use Illuminate\Http\Resources\Json\ResourceCollection;

class SaleOrderDetailCollection extends ResourceCollection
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
                'id' => $item->IDOrdenVentaDetalle,
                'saleOrderId' => (int)$item->IDOrdenVenta,
                'concept' => $item->NombreConcepto,
                'conceptId' => (int)$item->IDConcepto,
                'unitPrice' => (float) $item->PrecioUnitario,
                'quantity' => (float) $item->Cantidad,
                'vat' => (float) $item->Iva,
                'discount' => (float) $item->Bonificacion,
                'sku' => $item->SKU ?? null,
                'reservedStock' => (bool) $item->StockReservado,
                'currencyId' => (int)$item->IDMoneda,
                'variant' => $item->Variante,
            ];
        }

        return $data;
    }
}
