<?php

namespace App\Http\Resources;


use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Http\Resources\Json\JsonResource;

class IntegrationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $resource = $this->mapResourceNet($this->map())->merge($this->getRelatedTable());
        return $resource->toArray();
    }

    private function mapResourceNet(array $map): Collection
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
        $map = require(app_path("Validations/integration.php"));
        return array_merge($map['aditional-map'], $map['map'] ?? []);
    }

    private function getParameters()
    {
        $items = [];
        if ($this->relationLoaded('parameters')) {
            foreach ($this->parameters as $parameter){
                $items[$parameter['Clave']] = $parameter['Valor'];
            }
        }
        return $items;
    }

    private function getConfiguration()
    {
        $items = [];
        if ($this->relationLoaded('configuration')) {
            foreach ($this->configuration as $parameter){
                array_push($items, ['name' => $parameter->Nombre,"value"=>$parameter->Valor]);
            }
        }
        return $items;
    }

    private function getRelatedTable()
    {
        return [
            $this->mergeWhen($this->relationLoaded('parameters'), [
                'parameters' => $this->getParameters()
            ]),
            $this->mergeWhen($this->relationLoaded('configuration'), [
                'configuration' => $this->getConfiguration()
            ]),
        ];
    }
}