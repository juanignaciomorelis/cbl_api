<?php

namespace App\Http\Resources\Collection;

use App\Http\Resources\PlanAccountResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PlanAccountCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return  PlanAccountResource::collection($this->collection);
    }
}
