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
            $data[] = array_filter([
                'id' => $item->IDTributo,
                'description' => $item->Descripcion,
                'amount' => number_format($item->Importe, self::ROUND_NUMBER, '.', ''),
                'iva' => number_format($item->Iva, self::ROUND_NUMBER, '.', ''),
                'type' => $item->Tipo,
            ], function ($value) {
                return !is_null($value);
            });
        }

        return $data;
    }
}
