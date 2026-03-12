<?php

namespace App\Http\Resources;

use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class BudgetDetailsResource extends JsonResource
{
    private int $decimals;
    private array $config;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $this->decimals = (new ConfiguracionUsuarioRepository())->getImportDecimals();
        $this->config = require(app_path("Validations/budget-items.php"));

        $resource = $this->mapResource(array_merge(
            $this->map(),
            $this->relationsMap(),
        ));

        return  $resource->toArray();

    }

    private function map()
    {
        return array_merge($this->config['map'], $this->config['aditional-map'] ?? []);
    }

    private function mapResource(array $map)
    {
        $resource = collect([]);
        foreach ($map as $key => $value) {

            if (!is_array($value)) {
                $resource->put($value, $this->{$key});
            } elseif (empty($this->getRelation($key))) {
                $resource->put($key, null);
            } else {
                $resource->put($key, $this->mapRelations(collect([]), $value, $key, $this->resource, $key));
            }

        }

        $resource['unitPrice'] = round($resource['unitPrice'], $this->decimals);
        return $resource;
    }

    private function mapRelations(Collection $resource, array $relation, string $key, $entity, string $fullPath): Collection|array
    {
        $relationData = $entity->getRelation($key);

        // Si la relación es una colección (hasMany), mapear cada elemento
        if ($relationData instanceof \Illuminate\Database\Eloquent\Collection) {
            // Verificar si esta relación debe devolver solo el más reciente
            $mostRecentConfig = $this->getMostRecentConfig();
            if (isset($mostRecentConfig[$fullPath])) {

                if ($relationData->isEmpty()) {
                    return [];
                }

                $sortField = $mostRecentConfig[$fullPath];
                $mostRecent = $relationData->reduce(function ($max, $item) use ($sortField) {
                    if ($max === null) return $item;
                    $maxValue = $max->$sortField ?? -INF;
                    $itemValue = $item->$sortField ?? -INF;
                    return $itemValue > $maxValue ? $item : $max;
                });

                return $this->mapRelationItem($relation, $mostRecent, $fullPath);
            }

            // Para otras colecciones, devolver todos los elementos
            $mappedCollection = [];
            foreach ($relationData as $item) {
                $itemResource = $this->mapRelationItem($relation, $item, $fullPath);
                $mappedCollection[] = $itemResource->toArray();
            }
            return collect($mappedCollection);
        }

        // If the relation is a single object (belongsTo, hasOne)
        foreach ($relation as $relationKey => $relationValue) {
            if (!is_array($relationValue)) {
                $resource->put($relationValue, $relationData->$relationKey);
            } elseif (!array_key_exists($relationKey, $relationData->getRelations())) {
                $resource->put($relationKey, null);
            } else {
                $nestedPath = $fullPath . '.' . $relationKey;
                $resource->put(
                    $relationKey,
                    $this->mapRelations(collect([]), $relationValue, $relationKey, $relationData, $nestedPath)
                );
            }

        }

        return $resource;
    }

    /**
     * Maps a single relation item to the resource format
     *
     * @param array $relation The relation mapping configuration
     * @param mixed $item The relation item to map
     * @param string $fullPath The full dot-notation path to this relation
     * @return Collection The mapped relation data
     */
    private function mapRelationItem(array $relation, $item, string $fullPath): Collection
    {
        $itemResource = collect([]);
        foreach ($relation as $relationKey => $relationValue) {
            if (!is_array($relationValue)) {
                $itemResource->put($relationValue, $item->$relationKey);
            } elseif (!array_key_exists($relationKey, $item->getRelations())) {
                $itemResource->put($relationKey, null);
            } else {
                $nestedPath = $fullPath . '.' . $relationKey;
                $itemResource->put(
                    $relationKey,
                    $this->mapRelations(collect([]), $relationValue, $relationKey, $item, $nestedPath)
                );
            }
        }
        return $itemResource;
    }

    /**
     * Retrieves the configuration for relations that should return only the most recent item
     *
     * @return array Configuration mapping relation paths to sort fields (e.g., ["concept.stock" => "FechaModificacion"])
     */
    private function getMostRecentConfig(): array
    {
        return $this->config['most-recent'] ?? [];
    }

    private function relationsMap(): array
    {
        return $this->config['relations'] ?? [];
    }

    private function unitPriceWithoutIVA()
    {
        $subtotal = $this->PrecioUnitario;
        if ($this->Bonificacion > 0) {
            $subtotal = $subtotal - ($subtotal * $this->Bonificacion / 100);
        }
        return $subtotal;
    }

    private function unitPriceWithIva()
    {
        $subtotal = $this->PrecioUnitario;
        if ($this->Bonificacion > 0) {
            $subtotal = $subtotal - (($subtotal * $this->Bonificacion) / 100);
        }

        if ($this->Iva > 0) {
            $subtotal = $subtotal + (($subtotal * $this->Iva) / 100);
        }

        return $subtotal;
    }

    private function unitPriceWithIvaWithoutBonus()
    {
        $subtotal = $this->PrecioUnitario;
        if ($this->Iva > 0) {
            $subtotal = $subtotal + ($subtotal * $this->Iva / 100);
        }

        return $subtotal;
    }
}

