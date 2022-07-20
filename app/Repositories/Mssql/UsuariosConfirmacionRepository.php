<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\UsuariosConfirmacion;

class UsuariosConfirmacionRepository
{   
    private  $user_id;
    private  $country;

    public function __construct($user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create() : UsuariosConfirmacion
    {
        $now = date('Y-m-d H:i:s');

        return UsuariosConfirmacion::on($this->country)->create([
            'IDUsuario'                   => $this->user_id,
            'IDUsuarioAdicional'          => null,
            'Confirmacion'                => 0,
            'FechaConfirmacion'           => null,
            'FechaEnvio'                  => $now,
            'FechaExpiracionVerificacion' => date('Y-m-d H:i:s', strtotime('+24 hour', strtotime($now))),
            'Intentos'                    => 0,
            'Token'                       => null,
        ]);
        
    }

}