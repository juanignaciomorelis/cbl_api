<?php

namespace App\Http\Services;

use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use App\Repositories\Mssql\UsuarioAdicionalRepository;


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

    public function getUserId(int $additionalUserId): UsuariosAdicionales
    {
        $userAdicionalRepository = new UsuarioAdicionalRepository($additionalUserId, $this->dbCountry);
        return $userAdicionalRepository->getParentUserID();
    }
    
    public function inactivateAdditionalUsers($userId)
    {
        return UsuariosAdicionales::on($this->dbCountry)->where('IDUsuario', $userId)->update(['Activo' => false]);
    }

}