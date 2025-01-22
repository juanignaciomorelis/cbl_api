<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $resource = $this->mapResource($this->map());

        return $resource->toArray();
    }

    private function mapResource(array $map)
    {
        $resource = collect([]);
        foreach ($map as $key => $value) {

            if (!is_array($value)) {
                $resource->put($value, $this->{$key});
            } else {
                $resource->put($key, $this->mapResource($map));
            }
        }

        return $resource;
    }

    private function map()
    {
        return [
            "IDCategoria" => "categoryId",
            "IDUsuario" => "usuarioId",
            "Nombre" => "name",
            "Nivel" => "nivel",
            "IDPadre" => "parentId",
            "subcategories" => "subcategories"
        ];
    }

}
