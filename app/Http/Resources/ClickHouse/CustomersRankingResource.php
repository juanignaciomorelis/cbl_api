<?php

namespace App\Http\Resources\ClickHouse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomersRankingResource extends JsonResource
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
            'customer' => (string) ($resourceData['customer'] ?? ''),
            'total' => (float) ($resourceData['total'] ?? 0),
            'totalProduct' => (int) ($resourceData['totalProduct'] ?? 0),
        ];
    }
}


