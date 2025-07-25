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
        return UsuariosAdicionales::on($this->country)->where([['IDUsuario', $this->user_id], ['Activo',1]]);
    }

    public function inactivateUser($ids){
        if (!is_array($ids)) $ids = [$ids];
        $q = UsuariosAdicionales::on($this->country)
            ->where('IDUsuario', $this->user_id)
            ->whereIn('IDUsuarioAdicional', $ids);
        
        return $q->update([
            'Activo' => 0,
            'FechaBaja' => date('Y-m-d H:i:s'),
        ]);
    }
    
    public function createAdditionalUser($email, $pwd)
    {
        return UsuariosAdicionales::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'Email' => $email,
            'Pwd' => $pwd,
            'Activo' => true,
            'Tipo' => 'A',
            'FechaAlta' => date('Y-m-d H:i:s'),
            'EstaBloqueado' => false,
            'CantIntentos' => 0
        ]);
    }
}