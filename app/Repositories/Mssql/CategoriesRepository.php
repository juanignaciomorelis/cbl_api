<?php

namespace App\Repositories\Mssql;

use App\Models\Category;

class CategoriesRepository
{   
    private ?int $user_id;
    private ?string $country;

    public function __construct(?int $user_id = null, $country = null)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(int $user_id, string $name, int $level, $parent_id) : Category
    {
        return Category::on($this->country)->create([
            'IDUsuario' => $user_id,
            'Nombre'    => $name,
            'Nivel'     => $level,
            'IDPadre'   => $parent_id
        ]);
        
    }


    public function createInitial() : void
    {
        $category_parent =  Category::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'Nombre'    => 'General',
            'Nivel'     => 1,
            'IDPadre'   => null
        ]);

        
        $categorias_child = ['General', 'Honorarios', 'Gastos varios', 'Nafta', 'Equipamiento'];
        foreach($categorias_child as $categoria_child) {
            Category::on($this->country)->create([
                'IDUsuario' => $this->user_id,
                'Nombre'    => $categoria_child,
                'Nivel'     => 2,
                'IDPadre'   => $category_parent->IDCategoria
            ]);
        }
    }

    public function getCategoryById(?int $id): ?Category
    {
        if (!$id) {
            return null;
        }
        return Category::find($id);
    }

    public function getCategories()
    {
        return Category::with('subcategories')->whereNull('IDPadre');
    }
}