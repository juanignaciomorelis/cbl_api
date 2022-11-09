<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;

class UsuariosRepository
{   
    private  $user_id;
    private  $country;

    public function __construct($user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function companiesList( $parentID )
    {
        $IdParent = $parentID ? $parentID : $this->user_id;

        $query = Usuario::on($this->country)
                ->select('IDUsuario', 'RazonSocial')
                ->where('IDUsuario', $this->user_id)
                ->orWhere('IDUsuarioPadre', $IdParent);

        return $query->where('Activo', 1)->orderBy('FechaAlta', 'asc')
                ->get();
    }


    public function getCompany()
    {
        return Usuario::on($this->country)
            ->select('IDUsuario')
            ->where(
                ['IDUsuario', $this->user_id],
                ['IDUsuarioPadre', NULL],
                ['Activo', 1],
                ['EstaBloqueado', 0])
            ->first();
    }


    public function getChildCompany($IdParent)
    {
        return Usuario::on($this->country)
        ->select('IDUsuario')
        ->where(
            ['IDUsuario', $this->user_id],
            ['IDUsuarioPadre', $IdParent],
            ['Activo', 1],
            ['EstaBloqueado', 0])
        ->first();
    }


}