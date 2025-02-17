<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SaleConditionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $keys = $request->query('select') ? $this->queryParams($request->query('select')) : null;

        if ($keys) {
            $resource = $this->mapWithQueryParams($keys)->toArray();
        } else {
            $resource = $this->mapResource();
        }

        return array_merge($resource, [
            'default' => (string) (int) $this->PorDefecto,
            'automaticCollection' => (string) (int) $this->CobranzaAutomatica,
        ]);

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
        $map = require(app_path("Validations/sale-condition.php"));
        return array_merge($map['aditional-map'], $map['map'] ?? []);
    }
}
