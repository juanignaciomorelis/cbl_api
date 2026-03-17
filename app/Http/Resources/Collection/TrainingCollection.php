<?php

namespace App\Http\Resources\Collection;

use App\Http\Resources\TrainingResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class TrainingCollection extends ResourceCollection
{
    /**
     * Allow calling TrainingCollection::collection($resource) and return a
     * proper collection of TrainingResource instances. This avoids double-wrapping
     * or incorrect mapping when passing arrays (mocks) instead of models.
     *
     * @param mixed $resource
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public static function collection($resource)
    {
        return TrainingResource::collection($resource);
    }

    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return TrainingResource::collection($this->collection);
    }
}
