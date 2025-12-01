<?php

namespace App\Http\Resources\ClickHouse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class SalesVsBuysCollection extends ResourceCollection
{
    protected $metadata;

    public function __construct($resource, $metadata = [])
    {
        parent::__construct($resource);
        $this->metadata = $metadata;
        
        \Log::info('SalesVsBuysCollection - Constructor called:', [
            'metadata' => $this->metadata,
            'resource_type' => gettype($resource),
            'resource_count' => is_array($resource) ? count($resource) : 'not_array'
        ]);
    }

    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
    {
        // Si no hay datos, devolver array vacío
        if ($this->collection->isEmpty()) {
            return [
                'data' => [],
                'lastUpdate' => $this->metadata['lastUpdate'] ?? null,
                'currency' => $this->metadata['currency'] ?? null,
            ];
        }

        // Convertir resource a array si es necesario
        $resourceData = $this->resource;
        if (is_object($resourceData) && method_exists($resourceData, 'toArray')) {
            $resourceData = $resourceData->toArray();
        } elseif (is_object($resourceData)) {
            $resourceData = json_decode(json_encode($resourceData), true);
        }

        // Log para debugging de la estructura de datos
        \Log::info('SalesVsBuysCollection - Resource data structure:', [
            'resource' => $resourceData,
            'resource_type' => gettype($this->resource),
            'resource_keys' => is_array($resourceData) ? array_keys($resourceData) : 'not_array',
            'lastUpdate' => $resourceData['lastUpdate'] ?? 'not_found',
            'currency' => $resourceData['currency'] ?? 'not_found'
        ]);

        // Log para debugging
        \Log::info('SalesVsBuysCollection - Raw collection data:', [
            'collection' => $this->collection->toArray(),
            'collection_count' => $this->collection->count()
        ]);

        // Filtrar elementos vacíos o nulos
        $filteredCollection = $this->collection->filter(function ($item) {
            // Verificar si el item tiene datos válidos
            if (is_object($item)) {
                $itemArray = json_decode(json_encode($item), true);
            } else {
                $itemArray = $item;
            }
            
            \Log::info('SalesVsBuysCollection - Processing item:', [
                'item' => $itemArray,
                'is_valid' => !empty($itemArray) && !empty($itemArray['name']) && !empty($itemArray['data'])
            ]);
            
            // Excluir items vacíos o con name vacío
            return !empty($itemArray) && 
                   !empty($itemArray['name']) && 
                   !empty($itemArray['data']);
        });

        \Log::info('SalesVsBuysCollection - Filtered collection:', [
            'filtered_count' => $filteredCollection->count(),
            'filtered_data' => $filteredCollection->toArray()
        ]);

        // Log de metadatos
        \Log::info('SalesVsBuysCollection - Using metadata:', [
            'metadata' => $this->metadata,
            'lastUpdate' => $this->metadata['lastUpdate'] ?? 'not_found',
            'currency' => $this->metadata['currency'] ?? 'not_found'
        ]);

        // Usar metadatos pasados en el constructor
        return [
            'data' => SalesVsBuysResource::collection($filteredCollection),
            'lastUpdate' => $this->metadata['lastUpdate'] ?? null,
            'currency' => $this->metadata['currency'] ?? null,
        ];
    }
}


