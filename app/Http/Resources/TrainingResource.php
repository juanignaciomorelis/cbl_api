<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainingResource extends JsonResource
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
        $mapConcept = array_flip($this->map());
        $map = [];
        foreach($keys as $key){
            if(isset($mapConcept[$key])) $map[$mapConcept[$key]] = $mapConcept[$key];
        }

        return $map;
    }

    private function mapWithQueryParams($query){
        $map = $this->map();
        $resource = collect([]);
        foreach($query as $key){
            if($map[$key] ?? null) $resource->put($map[$key], $this->getValue($key));
        }

        return $resource;
    }

    private function mapResource(){
        $map = $this->map();
        $resource = collect([]);

        foreach($map as $key => $value){
            $resource->put($map[$key], $this->getValue($key));
        }

        return $resource->toArray();
    }

    /**
     * Safe accessor that works for arrays (mocks) and objects (Eloquent models).
     *
     * @param string $key
     * @return mixed
     */
    private function getValue(string $key)
    {
        // first try data_get on the underlying resource (handles arrays and objects)
        $value = data_get($this->resource, $key);

        // if not found, try property access (for nested JsonResource wrapping objects)
        if ($value === null && isset($this->{$key})) {
            return $this->{$key};
        }

        return $value;
    }

    private function map()
    {
        $map = require(app_path("Validations/training.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
    }
}
