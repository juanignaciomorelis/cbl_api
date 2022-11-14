<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionUsuario;

class ConfiguracionUsuarioRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getChangeType()
    {
        return ConfiguracionUsuario::on($this->country)->where('IDUsuario', $this->user_id)->where('Nombre', 'TipoDeCambioGlobal')->first();
    }
}