<?php

namespace App\Http\Resources;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        if ($request?->net) {
            $resource = $this->mapResourceNet($this->mapNet());
        } else {
            $resource = $this->mapResource(array_merge($this->map(),$this->relationsMap()));
        }

        return $resource->toArray();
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


    private function mapResourceNet(array $map)
    {
        $resource = collect([]);
        foreach ($map as $key => $value) {

            if (is_array($value)) {
                $resource = $this->mapRelationsNet($resource, $value, $key);
                continue;
            }

            $resource->put($value, $this->{$key});
        }

        return $resource;
    }

    private function mapRelationsNet(Collection $resource, array $relation, string $key): Collection
    {
        foreach ($relation as $relationKey => $relationValue) {

            if (is_array($relationValue)) {
                $key = "$key.$relationKey";
                $resource = $this->mapRelationsNet($resource, $relationValue, $key);
            } else {
                $keys = explode('.', $key);

                $value = $this;
                foreach ($keys as $keyFinal) {
                    $value = $value[$keyFinal];
                }

                $resource->put($relationValue, $value->$relationKey);
            }

        }

        return $resource;
    }

    private function map()
    {
        $map = require(app_path("Validations/budget.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
    }

    private function mapNet(): array
    {
        $map = require(app_path("Validations/budget.php"));
        return $map['net'] ?? [];
    }

    private function relationsMap(): array
    {
        $map = require(app_path("Validations/budget.php"));
        return $map['relations'] ?? [];
    }

}

