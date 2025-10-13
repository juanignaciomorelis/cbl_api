<?php

namespace App\Http\Resources\ClickHouse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnitsSoldResource extends JsonResource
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
            'total' => (int) ($resourceData['total'] ?? 0),
            'lastMonth' => (int) ($resourceData['lastMonth'] ?? 0),
            'lastYearSameMonth' => (int) ($resourceData['lastYearSameMonth'] ?? 0),
            'variation' => (float) ($resourceData['variation'] ?? 0),
        ];
    }
}


