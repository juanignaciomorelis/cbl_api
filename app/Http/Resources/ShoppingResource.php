<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class ShoppingResource extends JsonResource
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
            'IDCompra' => 'id',
            'IDUsuario' => 'user_id',
            'IDPersona' => 'person_id',
            'IDCategoria' => 'category_id',
            'Fecha' => 'date',
            'Importe2' => 'amount2',
            'Importe5' => 'amount5',
            'Importe10' => 'amount10',
            'Importe21' => 'amount21',
            'Importe27' => 'amount27',
            'Tipo' => 'type',
            'NroFactura' => 'invoice_number',
            'IIBB' => 'iibb',
            'Redondeo' => 'rounding',
            'Otros' => 'others',
            'FechaAlta' => 'created_at',
            'Observaciones' => 'observations',
            'Iva' => 'vat',
            'NoGravado' => 'no_taxed',
            'ImporteMon' => 'total_amount',
            'Rubro' => 'item',
            'Saldo' => 'balance',
            'Foto' => 'photo',
            'ImpNacional' => 'national_tax',
            'ImpMunicipal' => 'municipal_tax',
            'ImpInterno' => 'internal_tax',
            'PercepcionIVA' => 'vat_perception',
            'Exento' => 'exempt',
            'FechaEmision' => 'emission_date',
            'IDPlanDeCuenta' => 'account_plan_id',
            'FechaPrimerVencimiento' => 'first_due_date',
            'FechaSegundoVencimiento' => 'second_due_date',
            'Detallado' => 'detailed',
            'UsuarioAlta' => 'created_by',
            'UsuarioModifica' => 'updated_by',
            'Total' => 'total',
            'IDInventario' => 'inventory_id',
            'NroRemito' => 'remittance_number',
            'IDOrdenCompra' => 'purchase_order_id',
            'DescuentoGlobal' => 'global_discount',
            'IDMoneda' => 'currency_id',
            'TipoDeCambio' => 'exchange_rate',
            'Atributos' => 'attributes',
            'ConDespacho' => 'with_dispatch',
            'NCEConDespacho' => 'nce_with_dispatch',
            'NroFacturaAsociadaANCE' => 'associated_invoice_number_nce',
            'FechaModificacion' => 'updated_at',
            'PercepcionRG5329' => 'perception_rg5329',
            'TotalImpuestos' => 'total_taxes',
        ];
    }

    private function relationsMap(){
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
