<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\UsuariosEmpresa;

class UsuarioEmpresaRepository
{   
    private  $user_id;
    private  $country;

    public function __construct($user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function companiesList($status)
    {
        $query = UsuariosEmpresa::on($this->country)
                ->where('IDUsuarioAdicional', $this->user_id)
                ->whereHas('usuario', function($q) use ($status) {
                    $q->where('Activo', $status);
                    $q->where('EstaBloqueado', false);
                })
                ->get();
        
        return $query;
    }

    public function getCompaniesData()
    {
        $query = 
        'SELECT u.IDUsuario, u.IDUsuarioPadre, u.RazonSocial, u.Email, ua.Tipo 
        FROM UsuariosEmpresa ue 
        inner join Usuarios u on u.IDUsuario = ue.IDUsuario
        inner join UsuariosAdicionales ua  on ua.IDUsuarioAdicional = ue.IDUsuarioAdicional 
        where ue.IDUsuarioAdicional = ' . $this->user_id . '
        AND u.Activo = 1
        AND u.EstaBloqueado = 0;';
        
        return DB::connection($this->country)->select($query);
    }
    

    public function getParentData( int $userID)
    {
        $query = 
        'SELECT u.IDUsuario, u.RazonSocial, ua.Email, ua.Tipo, ua.IDUsuarioAdicional 
        FROM UsuariosEmpresa ue 
        inner join Usuarios u on u.IDUsuario = ue.IDUsuario
        inner join UsuariosAdicionales ua  on ua.IDUsuarioAdicional = ue.IDUsuarioAdicional 
        where ue.IDUsuario = ' . $userID . '
        AND ue.IDUsuarioAdicional ='. $this->user_id .'
        AND u.Activo = 1
        AND u.EstaBloqueado = 0;';
        
        return DB::connection($this->country)->select($query);
    }
    
    public function createUserCompany($additionalUserId)
    {
        UsuariosEmpresa::on()->create([
            'IDUsuario' => $this->user_id,
            'IDUsuarioAdicional' => $additionalUserId
        ]);
    }
}