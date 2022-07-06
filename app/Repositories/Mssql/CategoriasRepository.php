<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\Categorias;

class CategoriasRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(int $user_id, string $name, int $level, $parent_id) : Categorias
    {
        return Categorias::on($this->country)->create([
            'IDUsuario' => $user_id,
            'Nombre'    => $name,
            'Nivel'     => $level,
            'IDPadre'   => $parent_id
        ]);
        
    }


    public function createDefaultCategories() : void
    {
        $category_parent =  Categorias::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'Nombre'    => 'General',
            'Nivel'     => 1,
            'IDPadre'   => null
        ]);

        
        $categorias_child = ['General', 'Honorarios', 'Gastos varios', 'Nafta', 'Equipamiento'];
        foreach($categorias_child as $categoria_child) {
            Categorias::on($this->country)->create([
                'IDUsuario' => $this->user_id,
                'Nombre'    => $categoria_child,
                'Nivel'     => 2,
                'IDPadre'   => $category_parent->IDCategoria
            ]);
        }
    }

}