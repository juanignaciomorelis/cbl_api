<?php

namespace App\Http\Resources\ClickHouse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesResource extends JsonResource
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
            'total' => (float) ($resourceData['total'] ?? 0),
            'lastMonth' => (float) ($resourceData['lastMonth'] ?? 0),
            'actualYear' => (float) ($resourceData['actualYear'] ?? 0),
            'variation' => (float) ($resourceData['variation'] ?? 0),
        ];
    }
}


