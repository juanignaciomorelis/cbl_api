<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\Rubro;

class RubroRepository
{   
    private $user_id;
    private string $country;

    public function __construct($country, $user_id)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function createInitial()
    {
       return Rubro::on($this->country)->create([
        'Nombre'       => 'General',
        'IDRubroPadre' => null,
        'Activo'       => 1,
        'IDUsuario'    => $this->user_id
       ]); 
    }

}