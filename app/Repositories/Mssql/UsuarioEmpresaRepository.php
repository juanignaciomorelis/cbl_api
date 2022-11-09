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

    public function companiesList()
    {
        $query = 
        'SELECT u.IDUsuario, u.RazonSocial 
        FROM UsuariosEmpresa ue 
        inner join Usuarios u on u.IDUsuario = ue.IDUsuario 
        where ue.IDUsuarioAdicional = ' . $this->user_id . '
        and u.Activo = 1;';
        
        return DB::connection($this->country)->select($query);
    }

    public function getCompany()
    {
        return UsuariosEmpresa::on($this->country)
            ->select('IDUsuario')
            ->where('IDUsuarioAdicional', $this->user_id)
            ->first();
    }

}