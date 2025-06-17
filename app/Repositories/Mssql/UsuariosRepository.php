<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;

class UsuariosRepository
{   
    private  $user_id;
    private  $country;

    public function __construct( int $user_id, string $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function companiesList($parentID, $status, $loggedCompanyView)
    {
        $userId = $this->user_id;

        $query = Usuario::on($this->country)
                ->when($loggedCompanyView && !$parentID, function ($q) use ($userId) {
                    $q->where('IDUsuario', $userId);
                })
                ->when($status && $parentID, function ($q) use ($parentID) {
                    $q->where('IDUsuario', $parentID);
                })
                ->when(!$status && $parentID, function ($q) use ($userId) {
                    $q->where('IDUsuario', $userId);
                })
                ->when(!$status && !$loggedCompanyView && $parentID, function ($q) use ($userId) {
                    $q->where('IDUsuario', '<>', $userId);
                })
                ->when($parentID, function ($q) use ($parentID) {
                    $q->orWhere('IDUsuarioPadre', $parentID);
                })
                ->when(!$loggedCompanyView && $parentID, function ($q) use ($userId) {
                    $q->where('IDUsuario', '<>', $userId);
                })
                ->when(!$parentID, function ($q) use ($userId) {
                    $q->orWhere('IDUsuarioPadre', $userId);
                });

        return $query->where([['Activo', $status],['EstaBloqueado', 0]])
                ->orderBy('RazonSocial', 'asc')
                ->get();
    }

    public function getCompaniesData(mixed $parentID)
    {
        $IdParent = $parentID ? $parentID  : $this->user_id;

        $query = Usuario::on($this->country)
                ->select('IDUsuario', 'Email', 'IDUsuarioPadre')
                ->where('IDUsuario', $this->user_id)
                ->orWhere('IDUsuarioPadre', $IdParent);

        return $query->where([['Activo', 1],['EstaBloqueado', 0]])->orderBy('FechaAlta', 'asc')
                ->get();
    }

    public function setLastLogin()
    {
       return Usuario::on($this->country)
        ->where('IDUsuario', $this->user_id)
        ->update([
            'FechaUltLogin' => date("Y-m-d H:i:s")
        ]);
    }
    
    public function getParentData( int $userID)
    {
        return Usuario::on($this->country)
        ->select('IDUsuario', 'Email', 'IDUsuarioPadre')
        ->where([
            ['IDUsuario', $userID],
            ['IDUsuarioPadre', null],
            ['Activo', 1],
            ['EstaBloqueado', 0]
            ])
        ->orderBy('FechaAlta', 'asc')
        ->get();
    }


    public function getPhone( int $userID)
    {
        return Usuario::on($this->country)
        ->select('Telefono')
        ->where([
            ['IDUsuario', $userID],
            ['IDUsuarioPadre', null],
            ['Activo', 1],
            ['EstaBloqueado', 0]
            ])
        ->get('Telefono');
    }
}