<?php

namespace App\Http\Resources\Collection;

use App\Http\Resources\InventaryResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class InventaryCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return InventaryResource::collection($this->collection);
    }
}