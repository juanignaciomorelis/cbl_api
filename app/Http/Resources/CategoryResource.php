<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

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

            if ($this->{$key} instanceof Collection) {
                $resource->put($key, $this->mapRelations($this->{$key}));
            } else {
                $resource->put($value, $this->{$key});
            }
        }

        return $resource;
    }

    private function mapRelations($subcollection): Collection
    {
        $subCategories = collect([]);
        foreach ($subcollection as $subcategory) {
            $resource = collect([]);
            foreach ($this->mapSubCategory() as $key => $value) {
                $resource->put($value, $subcategory->{$key});
            }
            $subCategories->add($resource);
        }
        return $subCategories;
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

    private function mapSubCategory()
    {
        $map = $this->map();
        unset($map['subcategories']);
        return $map;
    }

}
