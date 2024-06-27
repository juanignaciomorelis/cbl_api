<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $resource = $this->mapResource(array_merge(
            $this->map(),
            $this->relationsMap(),
        ));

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

    private function map(){
        return [
            'IDPago' => 'id',
            'IDUsuario' => 'user_id',
            'IDPersona' => 'person_id',
            'FechaPago' => 'payment_date',
            'Observaciones' => 'observations',
            'FechaAlta' => 'created_at',
            'NroReferencia' => 'reference_number',
            'ImporteTotal' => 'total_amount',
            'UsuarioAlta' => 'created_by',
            'UsuarioModifica' => 'updated_by',
            'NroPago' => 'payment_number',
            'IDMoneda' => 'currency_id',
            'TipoDeCambio' => 'exchange_rate',
        ];
    }

    private function relationsMap(): array
    {
        return [
            'person' => [
                'NombreFantansia' => 'fantasy_name',
                'RazonSocial' => 'social_reason',
                'NroDocumento' => 'identification_number',
                'TipoDocumento' => 'identification_type',
                'Telefono' => 'phone',
            ],
        ];
    }
}
