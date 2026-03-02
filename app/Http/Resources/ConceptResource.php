<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ConceptResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $embedRelations = [];
        if ($request->has('embed')) {
            $embedRelations = explode(',', $request->query('embed'));
            $this->load($embedRelations);
            $embedRelations = array_combine($embedRelations, $embedRelations);
        }

        $keys = null;
        if ($request->query('select')) $keys = $this->queryParams($request->query('select'));
        if ($request->route()->uri === "api/concepts/filter") $keys = $this->filterMap($embedRelations);
        if ($keys) {
            $resource = $this->mapWithQueryParams($keys);
            return $resource->toArray();
        }

        $resource = $this->mapResource();
        $resource = array_merge($resource, [$this->mergeWhen($this->Tipo === "C", ["comboItems" => ComboConceptResource::collection($this->combo)])]);
        if ($this->Tipo === "P") {
            $resource = array_merge($resource, ['conceptStock' => ConceptStockResource::collection($this->stock)]);
            $conceptStock = collect($this->stock)->toArray();

            if (isset($resource['minStock'])) {
                $resource['minStock'] = isset($conceptStock[0]['StockMinimo']) ? $conceptStock[0]['StockMinimo'] : 0;
            } else {
                $resource = array_merge($resource, ['minStock' => $conceptStock[0]['StockMinimo']]);
            }
        }

        if (isset($this->childrenAttributes)) $resource = array_merge($resource, ['childrenAttributes' => $this->childrenAttributes]);

        return $resource;
    }

    private function queryParams($query)
    {
        $keys = explode(",", $query);
        $mapConcept = array_flip($this->map());
        $map = [];
        foreach ($keys as $key) {
            $map[$mapConcept[$key]] = $mapConcept[$key];
        }

        return $map;
    }

    private function mapWithQueryParams($query)
    {
        $map = $this->map();
        $relationsMap = $this->relationsMap();
        $relations = collect($relationsMap['relations']);
        $uniqueRelations = collect($relationsMap['single-relation']);
        $resource = collect([]);
        foreach ($query as $key) {
            if ($key == 'IDConceptoPadre' && !$this->{$key}) continue;

            if ($key === 'stock' && $this->Tipo === 'S') {
                continue;
            }

            if ($uniqueRelations->has($key)) {
                $relationData = $this->{$key} ?? null;
                $resource->put($map[$key] ?? $key, $this->processSingleRelation($relationData, $uniqueRelations[$key]));
            } elseif ($relations->has($key)) {
                $relationData = $this->{$key} ?? null;
                $resource->put($key, $this->processRelation($relationData, $relations[$key], $map[$key] ?? null));
            } elseif ($map[$key] ?? null) {
                $resource->put($map[$key], $this->{$key});
            }

        }

        return $resource;
    }

    private function mapResource()
    {
        $map = $this->map();
        $resource = collect([]);

        foreach ($map as $key => $value) {
            $resource->put($map[$key], $this->{$key});
        }

        return $resource->toArray();
    }

    private function map()
    {
        $map = require(app_path("Validations/concepts.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
    }

    private function filterMap(array $additional = []): array
    {
        $map = require(app_path("Validations/concepts.php"));
        $filterMap = array_merge($map['filter'] ?? [], $additional);
        return array_flip($filterMap);
    }

    private function relationsMap(): array
    {
        $map = require(app_path("Validations/concepts.php"));
        return [
            'single-relation' => $map['single-relation'] ?? [],
            'relations' => $map['relations'] ?? [],
        ];
    }

    private function processSingleRelation($relationData, $relationMappings): ?\Illuminate\Support\Collection
    {
        if ($relationData === null) {
            return null;
        }

        $relatedObject = collect();

        // Manejar colecciones
        if (is_object($relationData) && method_exists($relationData, 'isNotEmpty')) {
            if ($relationData->isEmpty()) {
                return $relatedObject;
            }

            $firstRecord = $relationData->first();
            return $this->mapRelationData($firstRecord, $relationMappings, $relatedObject);
        }

        if (is_object($relationData)) {
            return $this->mapRelationData($relationData, $relationMappings, $relatedObject);
        }

        return $relatedObject;
    }

    private function mapRelationData($record, $relationMappings, $relatedObject): \Illuminate\Support\Collection
    {
        foreach ($relationMappings as $originalKey => $mappedKey) {
            if ($mappedKey === 'stock') {
                $value = (float)($this->stockTotal ?? null);
            } elseif ($mappedKey === 'reserve') {
                $value = (float)($this->reserveTotal ?? $record[$originalKey] ?? $record->{$originalKey} ?? 0);
            } elseif ($mappedKey === 'availableStock') {
                $stock = (float)($this->stockTotal ?? $record['Stock'] ?? $record->Stock ?? 0);
                $reserva = (float)($this->reserveTotal ?? $record['Reserva'] ?? $record->Reserva ?? 0);
                $value = $stock - $reserva;
            } else {
                $value = $record[$originalKey] ?? $record->{$originalKey} ?? null;
            }

            $relatedObject->put($mappedKey, $value);
        }

        return $relatedObject;
    }

    private function processRelation($relationData, $relationMappings, $mappedKey = null): ?\Illuminate\Support\Collection
    {
        $relatedObject = collect();

        if ($relationData === null) return null;

        if (is_object($relationData) && method_exists($relationData, 'isNotEmpty')) {
            if ($relationData->isNotEmpty()) {
                $mappedCollection = collect($relationData)->map(function ($record) use ($relationMappings) {
                    $mappedData = [];
                    foreach ($relationMappings as $originalKey => $mappedKey) {
                        $mappedData[$mappedKey] = $record[$originalKey] ?? null;
                    }
                    return $mappedData;
                });
                $relatedObject = $mappedCollection;
            }
        } elseif (is_object($relationData)) {
            foreach ($relationMappings as $originalKey => $mappedKey) {
                $relatedObject->put($mappedKey, $relationData->{$originalKey} ?? null);
            }
        }

        return $relatedObject;
    }
}
