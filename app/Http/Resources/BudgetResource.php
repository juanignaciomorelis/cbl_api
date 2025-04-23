<?php

namespace App\Http\Resources;

use App\Providers\Addons\Facades\JWTAuth;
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
            $resource = $this->formatFields($this->mapResourceNet($this->mapNet()));
        } else {
            $resource = $this->mapResource(array_merge(
                $this->map(),
                $this->relationsMap(),
            ))->merge($this->getItems());

            //Por definición , el valor total siempre se devuelve con 2 decimales.
            if ($resource["totalNetAmount"]) $resource["totalNetAmount"] = number_format($resource["totalNetAmount"], 2, '.', '');
        }
        if(isset($resource["person"]["fixedDiscountPercentage"])) $resource["person"] = $this->transformPersonDiscount($resource["person"]);
        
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
        return array_merge( $map['aditional-map'], $map['map'] ?? []);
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

    private function formatFields($resource)
    {
        $resource['Nombre'] = empty($resource['Nombre']) ? null : $resource['Nombre'];
        $resource['Estado'] = $this->getStatusName($resource['Estado']);

        return $resource;
    }

    private function getStatusName($code){
        switch ($code) {
            case 'A':
                $code = 'Aprobado';
                break;
            case 'E':
                $code = 'Enviado';
                break;
            case 'B':
                $code = 'Borrador';
                break;
            case 'R':
                $code = 'Rechazado';
            break;
            case 'F':
                $code = 'Facturado';
                break;
        }
        return $code;
    }

    private function getItems(){
        $defaultCurrency = JWTAuth::user()->currencies->where('PorDefecto',1)->first();

        $items = [];
        if ($this->relationLoaded('budgetDetails')) {
            $items = [
                "currencyCode" => $this->currency->currencybase->CodigoMoneda,
                "receiptInSecondaryCurrency" => $this->IDMoneda != $defaultCurrency->IDMoneda,
                "iva" => $this->budgetDetails->sum(function ($x) {
                    return (($x->PrecioUnitario * (1 - $x->Bonificacion / 100)) * ($x->Iva / 100)) * $x->Cantidad;
                }),
                "items" => BudgetDetailsResource::collection($this->whenLoaded('budgetDetails')),
                "netoGravado" => $this->budgetDetails->where('Iva','>', 0)->sum(function ($bd){
                    $subtotal = $bd->PrecioUnitario;
                    if ($bd->Bonificacion > 0) {
                        $subtotal = $subtotal - ($subtotal * $bd->Bonificacion / 100);
                    }
                    return $bd->Cantidad * $subtotal;
                }),
                "noGravado" =>$this->budgetDetails->where('Iva', 0)->sum(function ($bd){
                    $subtotal = $bd->PrecioUnitario;
                    if ($bd->Bonificacion > 0) {
                        $subtotal = $subtotal - ($subtotal * $bd->Bonificacion / 100);
                    }
                    return $bd->Cantidad * $subtotal;
                }),
                "total" => number_format($this->ImporteTotalNeto, 2, '.', ''),
            ];
        }
        return $items;
    }

    protected function transformPersonDiscount($person)
    {
        $person["fixedDiscountPercentage"] = (float) $person["fixedDiscountPercentage"];
        return $person;
    }

}