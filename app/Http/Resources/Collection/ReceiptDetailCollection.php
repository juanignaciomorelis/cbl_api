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
            $data[] = array_filter([
                'id' => $item->IDDetalle,
                'receipt_id' => $item->IDComprobante,
                'description' => $item->Concepto,
                'quantity' => (int) $item->Cantidad,
                'unit_price' => number_format($item->PrecioUnitario, self::ROUND_NUMBER, '.', ''),
                'iva' => number_format($item->Iva, self::ROUND_NUMBER, '.', ''),
                'discount' => number_format($item->Bonificacion, self::ROUND_NUMBER, '.', ''),
                'concept' => $item->concept,
                'account_plan' => $item->accountPlan,
                'currency' => $item->currency,
                'category' => $item->category,
                'subscription' => $item->subscription,
                'inventory' => $item->inventory,
            ], function ($value) {
                  return !is_null($value);
            });
        }

        return $data;
    }
}
