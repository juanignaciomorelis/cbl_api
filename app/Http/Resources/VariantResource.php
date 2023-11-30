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
        $resource = array_merge($resource, ["variants" => ConceptResource::collection($this->variant)]);
        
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
        return collect($this->attributes)->groupBy('IDAtributo')->map(function ($group) {
            return $group->pluck('IDItemsAtributo')->toArray();
        });
    }

    private function map(){
        $map = require(app_path("Validations/concepts.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
    }
}
