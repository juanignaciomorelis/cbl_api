<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InventaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $resource = $this->mapResource();
        return $resource;
    }


    private function mapResource(){
        $map = $this->map();
        $resource = collect([]);

        foreach($map as $key => $value){
            $resource->put($map[$key], $this->{$key});
        }

        return $resource->toArray();
    }


    private function map(){
        return [
            "IDInventario"  => "id",
            "IDPuntoVenta"  => "salesPointId",
            "Nombre"        => "name",
            "IDProvincia"   => "provinceId",
            "IDCiudad"      => "cityId",
            "Direccion"     => "address",
            "Telefono"      => "phone",
            "FechaAlta"     => "createdAt",
            "Activo"        => "active",
            "PorDefectoReservas"    => "defaultReservation",
            "FechaUltimoInventarioFisico"   => "lastDatePhysicsInventary",
            "isLastBilled" => "isLastBilled"
        ];
    }
}