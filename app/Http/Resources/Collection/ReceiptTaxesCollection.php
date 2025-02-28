<?php

namespace App\Http\Resources\Collection;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ReceiptTaxesCollection extends ResourceCollection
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
                'receiptTaxesId' => $item->IDTributo,
                'description' => $item->Descripcion,
                'amount' => $item->Importe,
                'iva' => $item->Iva,
                'type' => $item->Tipo,
            ];
        }

        return $data;
    }
}
