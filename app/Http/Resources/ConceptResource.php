<?php

namespace App\Http\Resources;

use App\Http\Resources\ComboConceptResource;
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
        $resource = array_merge($resource, [$this->mergeWhen($this->Tipo === "C", ["comboItems" => ComboConceptResource::collection($this->combo)])]);
        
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
            $resource->put($map[$key], $this->{$key});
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
            "IDMoneda" => "currencyId",
            "PrecioUnitario" => "unitPrice",
            "Iva" => "iva",
            "Observaciones" => "observations",
            "CostoInterno" => "internalCost",
            "StockMinino" => "minStock",
            "CodigoOEM" => "oemCode",
            "IDPersona" => "personId",
            "Rentabilidad" => "profitability",
            "IDUsuario" => "userId",
            "CodigoBarras" => "Barcode",
            "IDRubro" => "headingId",
            "IDSubRubro" => "subHeadingId",
            "IDPlanDeCuentaCompras" => "purchasePlanId",
            "IDPlanDeCuentaVentas" => "salePlanId",
            "IDPlanDeCuentaMercaderia" => "merchandisePlanId",
            "PrecioAutomatico" => "autoPrice",
            "Visible" => "visible",
            "MostrarDetallado" => "showDetailed",
            "ConDespacho" => "whitDispatched",
            "AplicaRG5329" => "RG5329",
            "FechaAlta" => "createdAt",    
            "Foto" => "image",
            "IDConceptoPadre" => "parentConceptId",
            "PrecioFinal" => "finalPrice",
            "FechaModificacion" => "updatedAt",
            "FechaModificacionPrecio" => "umpdatedAtPrice",
            "CodigoProveedor" => "providerCode",
            "AplicaRG5329" => "RG5329",
        ];
    }
     

}

