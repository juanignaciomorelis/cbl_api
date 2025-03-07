<?php

namespace App\Http\Resources;

use App\Http\Resources\ComboConceptResource;
use App\Http\Resources\ConceptStockResource;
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
        if($request->route()->uri === "api/concepts/filter") $keys = $this->filterMap();
        if($keys){
            $resource = $this->mapWithQueryParams($keys);
            return $resource->toArray();
        }

        $resource = $this->mapResource();
        $resource = array_merge($resource, [$this->mergeWhen($this->Tipo === "C", ["comboItems" => ComboConceptResource::collection($this->combo)])]);
        if ($this->Tipo === "P") {
            $resource = array_merge($resource, ['conceptStock' => ConceptStockResource::collection($this->stock)]);
            $conceptStock = collect($this->stock)->toArray();

            if (isset($resource['minStock'])) {
                $resource['minStock'] = isset($conceptStock[0]['StockMinimo']) ? $conceptStock[0]['StockMinimo']:0;
            } else {
                $resource = array_merge($resource,['minStock' => $conceptStock[0]['StockMinimo']]);
            }
        }

        if (isset($this->childrenAttributes)) $resource = array_merge($resource, ['childrenAttributes' => $this->childrenAttributes]);

        return $resource;        
    }

    private function queryParams($query){
        $keys = explode(",", $query);
        $mapConcept = array_flip($this->map());
        $map = [];
        foreach($keys as $key){
            $map[$mapConcept[$key]] = $mapConcept[$key];
        }

        return $map;
    }

    private function mapWithQueryParams($query){
        $map = $this->map();
        $resource = collect([]);
        foreach($query as $key){            
            if ($key == 'IDConceptoPadre' && !$this->{$key}) continue;
            if($map[$key] ?? null) $resource->put($map[$key], $this->{$key});
        }
        $stock = (float) data_get($this->stock, '0.Stock', 0);
        $resource->put('stock', $stock);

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
        $map = require(app_path("Validations/concepts.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
    }

    private function filterMap(){
        $map = require(app_path("Validations/concepts.php"));
        return array_flip(array_merge($map['filter'] ?? []));
    }
     
}