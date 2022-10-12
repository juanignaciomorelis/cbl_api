<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class UsuariosRepository
{   
    private  $user_id;
    private  $country;

    public function __construct($user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function companieList($userId)
    {
        $query = 
        "SELECT 
            IDUsuario, 
            RazonSocial 
        FROM 
            Usuarios
        WHERE 
            IDUsuario = $userId
        OR IDUsuarioPadre = $userId
        AND Activo = 1
        ORDER BY FechaAlta;";

        return DB::select($query);        
    }


}