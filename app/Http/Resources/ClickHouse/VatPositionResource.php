<?php

namespace App\Http\Resources\ClickHouse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VatPositionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        // Convertir resource a array si es necesario
        $resourceData = $this->resource;
        if (is_object($resourceData)) {
            $resourceData = json_decode(json_encode($resourceData), true);
        }

        return [
            'salesVat' => (float) ($resourceData['salesVat'] ?? 0),
            'buysVat' => (float) ($resourceData['buysVat'] ?? 0),
            'totalVat' => (float) ($resourceData['totalVat'] ?? 0),
        ];
    }
}


