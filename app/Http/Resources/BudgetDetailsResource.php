<?php

namespace App\Http\Resources;

use App\Models\BudgetDetail;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetDetailsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $resource = $this->mapResource(array_merge(
            $this->map(),
            $this->relationsMap(),
        ))->merge([
            "unitPriceWithoutIVA" => $this->unitPriceWithoutIVA(),
            "unitPriceWithIva" => $this->unitPriceWithIva(),
            "unitPriceWithIvaWithoutBonus" => $this->unitPriceWithIvaWithoutBonus(),
            "totalWithoutIva" => $this->Cantidad * $this->unitPriceWithoutIVA(),
            "totalWithIva" => $this->Cantidad * $this->unitPriceWithIva(),

        ]);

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

        return $resource;
    }

    private function mapRelations(Collection $resource, array $relation, string $key, $entity): Collection
    {
        foreach ($relation as $relationKey => $relationValue) {

            if (!is_array($relationValue)) {
                $resource->put($relationValue, $entity->getRelation($key)->$relationKey);
            } elseif (!array_key_exists($relationKey, $entity->getRelation($key)->getRelations())) {
                $resource->put($relationKey, null);
            } else {
                $resource->put(
                    $relationKey,
                    $this->mapRelations(collect([]), $relationValue, $relationKey, $entity->getRelation($key))
                );
            }

        }

        return $resource;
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

