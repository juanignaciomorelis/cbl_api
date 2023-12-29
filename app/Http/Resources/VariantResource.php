<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VariantResource extends JsonResource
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
        $resource = array_merge($resource, ["attributes" => $this->attributeFilter()]);
        $resource = array_merge($resource, ["variant" => ConceptResource::collection($this->variant)]);
        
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

    private function attributeFilter()
    {
        if (isset($this->attributes)) return $this->mapAttributes();

        return collect($this->conceptsAttributes)->groupBy('IDAtributo')->map(function ($group) {
            return $group->pluck('IDItemsAtributo')->toArray();
        });
    }

    private function mapAttributes(){
        $itemInUse = $this->conceptsAttributes->pluck('IDItemsAtributo')->unique();

        $attributes = [];
        foreach ($this->attributes as $attribute) {
            if (!isset($attributes[$attribute->Nombre])) {
                $items = $attribute->items->map(function ($item) use ($itemInUse) {
                    $item->id    = $item->IDItemsAtributos;
                    $item->name  = $item->Nombre;
                    $item->inUse = $itemInUse->contains($item->IDItemsAtributos) ? 1 : 0;
                    
                    unset(
                        $item->IDAtributo,
                        $item->IDItemsAtributos,
                        $item->Nombre,
                        $item->Descripcion,
                        $item->Activo,
                        $item->FechaDeBaja);

                    return $item;
                });
                
                $attributes[] = [
                    'id' => $attribute->IDAtributo,
                    'name' => $attribute->Nombre,
                    'items' => $items,
                ];
            }
        }
        return $attributes;
    }

    private function map(){
        $map = require(app_path("Validations/concepts.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
    }
}
