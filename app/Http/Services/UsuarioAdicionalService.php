<?php

namespace App\Http\Services;

use App\Models\Usuario;
use App\Models\UsuariosAdicionales;


class UsuarioAdicionalService
{

    private string $dbCountry;

    public function __construct(string $dbCountry)
    {
        $this->dbCountry = $dbCountry;
    }
    
    public function getById($userId)
    {   
        return UsuariosAdicionales::on($this->dbCountry)->where('IDUsuarioAdicional', $userId)->first();
    }

}
