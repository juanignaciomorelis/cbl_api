<?php

namespace App\Http\Resources\ClickHouse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PendingPaymentsCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
    {
        // Log para debugging
        \Log::info('PendingPaymentsCollection - Resource data:', [
            'resource' => $this->resource,
            'resource_type' => gettype($this->resource),
            'resource_keys' => is_array($this->resource) ? array_keys($this->resource) : 'not_array'
        ]);

        // El resource puede venir como Collection o array
        $resourceData = $this->resource;
        if (is_object($resourceData) && method_exists($resourceData, 'toArray')) {
            $resourceData = $resourceData->toArray();
        }

        // El resource viene con estructura: ["Items" => [...], "TotalItems" => X]
        $items = $resourceData['Items'] ?? [];
        $totalItems = $resourceData['TotalItems'] ?? 0;
        
        \Log::info('PendingPaymentsCollection - Extracted data:', [
            'items' => $items,
            'items_count' => is_array($items) ? count($items) : 'not_array',
            'totalItems' => $totalItems,
            'totalItems_type' => gettype($totalItems)
        ]);
        
        // Si no hay datos, devolver array vacío
        if (empty($items) || !is_array($items)) {
            return [
                'items' => [],
                'totalItems' => 0,
            ];
        }

        // Procesar cada item individualmente
        $processedItems = [];
        foreach ($items as $item) {
            \Log::info('PendingPaymentsCollection - Processing item:', ['item' => $item]);
            $processedItems[] = new PendingPaymentsResource($item);
        }

        return [
            'items' => $processedItems,
            'totalItems' => (int) $totalItems, // Asegurar que sea un entero
        ];
    }
}


