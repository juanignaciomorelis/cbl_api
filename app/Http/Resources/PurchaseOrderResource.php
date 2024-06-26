<?php

namespace App\Http\Resources;

use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Collection;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseOrderResource extends JsonResource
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
        ))->merge(["currencyCode" => $this->currency->currencybase->CodigoMoneda]);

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

    private function map()
    {
        $map = require(app_path("Validations/purchase-order.php"));

        if(JWTAuth::country() == 'cl' || JWTAuth::country() == 'uy'){
            return array_merge(  $map['map'], $map['cl-uy'] ?? []);
        }
        return $map['map'] ?? [];
    }

    private function relationsMap(): array
    {
        $map = require(app_path("Validations/purchase-order.php"));
        return $map['relations'] ?? [];
    }

}