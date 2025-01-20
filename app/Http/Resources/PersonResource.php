<?php

namespace App\Http\Resources;

use Illuminate\Support\Arr;
use Illuminate\Http\Resources\Json\JsonResource;

class PersonResource extends JsonResource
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
            if($key == "PorcentajeDescFijo") $this->{$key} = (float)$this->{$key};
            if($map[$key] ?? null) $resource->put($map[$key], $this->{$key});
        }
        return $resource;
    }

    private function mapResource(){
        $map = $this->map();
        $resource = collect([]);

        foreach($map as $key => $value){
            if($key == "PorcentajeDescFijo") $this->{$key} = (float)$this->{$key};
            $resource->put($map[$key], $this->{$key});
        }
        return $resource->toArray();
    }

    public function map(){
        $map = require(app_path('Validations/people.php'));
        $map = array_merge($map["map"], $map["aditional-map"]);
        return $map;
    }
}
