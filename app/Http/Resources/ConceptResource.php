<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ConceptResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $keys = null;
        if($request->query('select')) $keys = $this->queryParams($request->query('select'));
       

        if($keys){
            $resource = $this->mapWithQueryParams($keys);
            return $resource->toArray();
        }

        $resource = $this->mapResource();
        $resource = array_merge($resource, [$this->mergeWhen($this->Tipo === "C", ["comboItems" => $this->combo])]);
        
        return $resource;
        
    }

    private function queryParams($query){
        $keys = explode(",", $query);
        $map = [];
        foreach($keys as $key){
            $map[$key] = $key;
        }

        return $map;
    }

    private function mapWithQueryParams($query){
        $map = $this->map();
        $resource = collect([]);
        foreach($query as $key){
            if($map[$key] ?? null) $resource->put($map[$key], $this->{$key});
        }

        return $resource;
    }

    private function mapResource(){
        $map = $this->map();
        $resource = collect([]);

        foreach($map as $key => $value){
            if($this?->{$key}) $resource->put($map[$key], $this->{$key});
        }

        return $resource->toArray();
    }

    private function map(){
        return [
            "IDConcepto" => "id",
            "Nombre" => "name",
            "Codigo" => "code",
            "Tipo" => "type",
            "Descripcion" => "description",
            "Estado" => "status",
            "IDMoneda" => "idMoneda",
            "PrecioUnitario" => "unitPrice",
            "Iva" => "iva",
            "Stock" => "stock",
            "Observaciones" => "observations",
            "CostoInterno" => "internalCost",
            "StockMinino" => "minStock",
            "CodigoOEM" => "oemCode",
            "IDPersona" => "idPersona",
            "Rentabilidad" => "profitability",
            "IDUsuario" => "idUsuario",
            "CodigoBarras" => "Barcode",
            "IDRubro" => "idRubro",
            "IDSubRubro" => "idSubRubro",
            "IDPlanDeCuentaCompras" => "idPlanDeCuentaCompra",
            "IDPlanDeCuentaVentas" => "idPlanDeCuentaVenta",
            "IDPlanDeCuentaMercaderia" => "idPlanDeCuentaMercaderia",
            "PrecioAutomatico" => "automaticPrice",
            "Visible" => "visible",
            "MostrarDetallado" => "showDetailed",
            "ConDespacho" => "whitDispatched",
        ];
    }
     

}


