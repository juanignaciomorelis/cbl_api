<?php

namespace App\Http\Resources;

use App\Http\Resources\Collection\SaleOrderDetailCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class SaleOrderResource extends JsonResource
{
    public function __construct(
        $resource,
        private readonly bool $isFromCollection = false,
    ) {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        if ($this->isFromCollection) {
            return $this->mapResource($this->map())->toArray();
        }

        $resource = $this->mapResource(array_merge(
            $this->map(),
            $this->relationsMap(),
        ))->merge([
            'items' => new SaleOrderDetailCollection($this->saleOrderDetail),
        ]);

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
            "IDUsuario" => "userId",
            "IDPersonaComprador" => "buyerPersonId",
            "IDIntegracion" => "integrationId",
            "NroOrden" => "orderNumber",
            "FechaCreacion" => "createdAt",
            "FechaVencimiento" => "expirationDate",
            "FechaModificacion" => "updatedAt",
            "Estado" => "status",
            "PrecioTotal" => "totalPrice",
            "PrecioEnvio" => "shippingPrice",
            "DescuentoTotal" => "totalDiscount",
            "IDComprobante" => "receiptId",
            "MetodoPago" => "paymentMethod",
            "Observaciones" => "observations",
            "NombreComprador" => "buyerName",
            "ApellidoComprador" => "buyerLastName",
            "MailComprador" => "buyerEmail",
            "ApodoComprador" => "buyerNickname",
            "EstadoEnvio" => "shippingStatus",
            "IDShipping" => "shippingId",
            "IDPack" => "packId",
            "FechaAlta" => "highDate",
            "IDMoneda" => "currencyId",
            "TipoDeCambio" => "exchangeRate",
            "TipoEnvio" => "shippingType",
            "Origen" => "origin",
            "IDInventario" => "inventoryId",
            "NroRefExterna" => "externalRefNumber",
            "IDVendedor" => "sellerId",
            "NroOrdenVisible" => "visibleOrderNumber",
            "EstadoWMS" => "wmsStatus",
        ];
    }

    private function relationsMap()
    {
        return [
            'buyerPerson' => [
                'NombreFantansia' => 'fantasyName',
                'RazonSocial' => 'socialReason',
                'NroDocumento' => 'identificationNumber',
                'TipoDocumento' => 'identificationType',
                'Telefono' => 'phone',
            ],
            'integration' => [
                "IDIntegracion" => "integrationId",
            ],
            'receipt' => [
                'IDUsuario' => 'userId',
                'IDPersona' => 'personId',
                'IDMoneda' => "currencyId",
                'IDPuntoVenta' => "salePointId",
                'Tipo' => 'type',
                'Numero' => 'number',
                'FechaComprobante' => 'receiptDate',
                'Modo' => 'mode',
                'ImporteTotalNeto' => 'totalNetAmount',
                'ImporteTotalBruto' => 'totalGrossAmount',
                'FechaCAE' => 'caeDate',
                'FechaAlta' => 'createdAt',
            ],
            'inventory' => [
                "IDInventario" => "id",
                "IDPuntoVenta" => "salesPointId",
                "Nombre" => "name",
                "IDProvincia" => "provinceId",
                "IDCiudad" => "cityId",
                "Direccion" => "address",
                "Telefono" => "phone",
                "FechaAlta" => "createdAt",
                "Activo" => "active",
                "PorDefectoReservas" => "defaultReservation",
                "FechaUltimoInventarioFisico" => "lastDatePhysicsInventory",
            ],
        ];
    }
}
