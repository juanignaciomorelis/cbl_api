<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;

class UsuariosRepository
{   
    private  $user_id;
    private  $country;

    public function __construct( int $user_id, string $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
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