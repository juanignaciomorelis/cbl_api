<?php

namespace App\Http\Resources;

use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class BudgetDetailsResource extends JsonResource
{
    private int $decimals;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $this->decimals = (new ConfiguracionUsuarioRepository())->getImportDecimals();

        $resource = $this->mapResource(array_merge(
            $this->map(),
            $this->relationsMap(),
        ));

        return  $resource->toArray();

    }

    private function map()
    {
        $map = require(app_path("Validations/budget-items.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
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
                $resource->put($key, $this->mapRelations(collect([]), $value, $key, $this->resource));
            }

        }

        $resource['unitPrice'] = round($resource['unitPrice'], $this->decimals);
        return $resource;
    }

    private function mapRelations(Collection $resource, array $relation, string $key, $entity)
    {
        $relationData = $entity->getRelation($key);

        // Si la relación es una colección (hasMany), mapear cada elemento
        if ($relationData instanceof \Illuminate\Database\Eloquent\Collection) {
            // Verificar si esta relación debe devolver solo el más reciente
            $mostRecentConfig = $this->getMostRecentConfig();
            if (isset($mostRecentConfig[$key]) && $relationData->isNotEmpty()) {
                $sortField = $mostRecentConfig[$key];
                $mostRecent = $relationData->sortByDesc($sortField)->first();
                $itemResource = collect([]);
                foreach ($relation as $relationKey => $relationValue) {
                    if (!is_array($relationValue)) {
                        $itemResource->put($relationValue, $mostRecent->$relationKey);
                    } elseif (!array_key_exists($relationKey, $mostRecent->getRelations())) {
                        $itemResource->put($relationKey, null);
                    } else {
                        $itemResource->put(
                            $relationKey,
                            $this->mapRelations(collect([]), $relationValue, $relationKey, $mostRecent)
                        );
                    }
                }
                return $itemResource;
            }

            // Para otras colecciones, devolver todos los elementos
            $mappedCollection = [];
            foreach ($relationData as $item) {
                $itemResource = collect([]);
                foreach ($relation as $relationKey => $relationValue) {
                    if (!is_array($relationValue)) {
                        $itemResource->put($relationValue, $item->$relationKey);
                    } elseif (!array_key_exists($relationKey, $item->getRelations())) {
                        $itemResource->put($relationKey, null);
                    } else {
                        $itemResource->put(
                            $relationKey,
                            $this->mapRelations(collect([]), $relationValue, $relationKey, $item)
                        );
                    }
                }
                $mappedCollection[] = $itemResource->toArray();
            }
            return collect($mappedCollection);
        }

        // Si la relación es un solo objeto (belongsTo, hasOne)
        foreach ($relation as $relationKey => $relationValue) {
            if (!is_array($relationValue)) {
                $resource->put($relationValue, $relationData->$relationKey);
            } elseif (!array_key_exists($relationKey, $relationData->getRelations())) {
                $resource->put($relationKey, null);
            } else {
                $resource->put(
                    $relationKey,
                    $this->mapRelations(collect([]), $relationValue, $relationKey, $relationData)
                );
            }

        }

        return $resource;
    }

    private function getMostRecentConfig(): array
    {
        $map = require(app_path("Validations/budget-items.php"));
        return $map['most-recent'] ?? [];
    }

    private function relationsMap(): array
    {
        $map = require(app_path("Validations/budget-items.php"));
        return $map['relations'] ?? [];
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

