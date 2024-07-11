<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class SaleOrderResource extends JsonResource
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
        ));

        return $resource->toArray();
    }

    private function mapResource(array $map)
    {
        $resource = collect();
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
        return [
            "IDOrdenVenta" => "id",
            "IDUsuario" => "user_id",
            "IDPersonaComprador" => "buyer_person_id",
            "IDIntegracion" => "integration_id",
            "NroOrden" => "order_number",
            "FechaCreacion" => "created_at",
            "FechaVencimiento" => "expiration_date",
            "FechaModificacion" => "updated_at",
            "Estado" => "status",
            "PrecioTotal" => "total_price",
            "PrecioEnvio" => "shipping_price",
            "DescuentoTotal" => "total_discount",
            "IDComprobante" => "receipt_id",
            "MetodoPago" => "payment_method",
            "Observaciones" => "observations",
            "NombreComprador" => "buyer_name",
            "ApellidoComprador" => "buyer_last_name",
            "MailComprador" => "buyer_email",
            "ApodoComprador" => "buyer_nickname",
            "EstadoEnvio" => "shipping_status",
            "IDShipping" => "shipping_id",
            "IDPack" => "pack_id",
            "FechaAlta" => "high_date",
            "IDMoneda" => "currency_id",
            "TipoDeCambio" => "exchange_rate",
            "TipoEnvio" => "shipping_type",
            "Origen" => "origin",
            "IDInventario" => "inventory_id",
            "NroRefExterna" => "external_ref_number",
            "IDVendedor" => "seller_id",
            "NroOrdenVisible" => "visible_order_number",
            "EstadoWMS" => "wms_status",
        ];
    }

    private function relationsMap()
    {
        return [
            'buyerPerson' => [
                'NombreFantansia' => 'fantasy_name',
                'RazonSocial' => 'social_reason',
                'NroDocumento' => 'identification_number',
                'TipoDocumento' => 'identification_type',
                'Telefono' => 'phone',
            ],
            'integration' => [
                "IDIntegracion" => "integration_id",
            ],
            'receipt' => [
                'IDUsuario' => 'user_id',
                'IDPersona' => 'person_id',
                'IDMoneda' => 'currency_id',
                'IDPuntoVenta' => 'sale_point_id',
                'Tipo' => 'type',
                'Numero' => 'number',
                'FechaComprobante' => 'receipt_date',
                'Modo' => 'mode',
                'ImporteTotalNeto' => 'total_net_amount',
                'ImporteTotalBruto' => 'total_gross_amount',
                'FechaCAE' => 'CAE_date',
                'FechaAlta' => 'created_at',
            ],
            'inventory' => [
                "IDInventario" => "id",
                "IDPuntoVenta" => "sales_point_id",
                "Nombre" => "name",
                "IDProvincia" => "province_id",
                "IDCiudad" => "city_id",
                "Direccion" => "address",
                "Telefono" => "phone",
                "FechaAlta" => "created_at",
                "Activo" => "active",
                "PorDefectoReservas" => "default_reservation",
                "FechaUltimoInventarioFisico" => "last_date_physics_inventory",
            ],
        ];
    }
}
