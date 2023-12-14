<?php

namespace App\Http\Resources\Entities;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {

        $resource = $this->mapResource($request);
        
        return $resource;
    }

    private function mapResource(Request $request) : Array{
        $map = $request->net ? $this->mapNet() : $this->map();
        $resource = collect([]);

        foreach($map as $key => $value){
            $resource->put($map[$key], $this->{$key});
        }

        return $resource->toArray();
    }

    private function map(){
        return [
            "IDBancoBase" => "id",
            "Nombre" => "name",
        ]; 
    }

    private function mapNet(){
        return [
            "IDBancoBase" => "ID",
            "Nombre" => "Nombre",
        ]; 
    }
}
