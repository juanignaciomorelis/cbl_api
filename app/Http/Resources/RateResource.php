<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RateResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'ivaRateId' => $this->IDTasaIva,
            'iva' => $this->Iva,
            'rateDetail' => $this->IvaDetalle,
            'default' => $this->default
        ];
    }
}