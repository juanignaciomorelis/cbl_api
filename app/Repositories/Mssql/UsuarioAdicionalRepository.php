<?php

namespace App\Repositories\Mssql;

use App\Models\UsuariosAdicionales;

class UsuarioAdicionalRepository
{   
    private  $user_id;
    private  $country;

    public function __construct($user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getParentUserID()
    {
        return UsuariosAdicionales::on($this->country)->select('IDUsuario')->where('IDUsuarioAdicional', $this->user_id)->first();
    }


}