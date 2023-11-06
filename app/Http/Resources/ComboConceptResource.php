<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ComboConceptResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return $this->mapResource();
    }

    private function mapResource(){
        $map = $this->map();
        $resource = collect([]);

        foreach($map as $key => $value){
            $resource->put($map[$key], $this->{$key});
        }
        $resource= $resource->merge([
            "name"          => $this->item?->Nombre,
            "sku"           => $this->item?->Codigo,
            "internalCost"  => $this->item?->CostoInterno,
            "unitPrice"     => $this->item?->PrecioUnitario,
            "finalPrice"    => $this->item?->PrecioFinal,
        ]);
        return $resource->toArray();
    }

    private function map(){
        $map = require(app_path("Validations/combo-items.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
    }
}
