<?php

namespace App\Repositories\Mssql;

use App\Models\UsuariosAdicionales;
use Illuminate\Support\Facades\DB;

class UsuariosAdicionalesRepository
{
    private  $user_id;
    private  $country;

    public function __construct( int $user_id, string $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getAdditionalUser(){
        return UsuariosAdicionales::on($this->country)
            ->where('IDUsuario', $this->user_id)
            ->whereNull('FechaBaja');
    }

    public function inactivateUser($ids){
        if (!is_array($ids)) $ids = [$ids];
        $q = UsuariosAdicionales::on($this->country)
            ->where('IDUsuario', $this->user_id)
            ->whereNull('FechaBaja')
            ->whereIn('IDUsuarioAdicional', $ids);
        
        return $q->update([
            'Activo' => 0,
            'FechaBaja' => date('Y-m-d H:i:s'),
        ]);
    }

}