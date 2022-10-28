<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class UsuariosRepository
{   
    private  $user_id;
    private  $country;

    public function __construct( int $user_id, string $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function companieList()
    {
        $query = Usuario::on($this->country)
                ->select('IDUsuario', 'RazonSocial')
                ->where('IDUsuario', $this->user_id)
                ->orWhere('IDUsuarioPadre', $this->user_id);

        return $query->where('Activo', 1)->orderBy('FechaAlta', 'asc')
                ->get();
    }


    public function setLastLogin()
    {
       return Usuario::on($this->country)
        ->where('IDUsuario', $this->user_id)
        ->update([
            'FechaUltLogin' => date("Y-m-d H:i:s")
        ]);
    }

}