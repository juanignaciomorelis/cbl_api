<?php

namespace App\Repositories\Mssql;

use App\Models\UsuarioAddin;

class UsuarioAddinRepository
{   
    private int $userId;
    private string $country;

    public function __construct(int $userId, $country)
    {
        $this->userId = $userId;
        $this->country = $country;
    }

    public function setUserAddin(int $idAddin): UsuarioAddin
    {
        return UsuarioAddin::on($this->country)->create([
            'IDAddin'   => $idAddin,
            'IDUsuario' => $this->userId,
            'FechaDesde' => date('Y-m-d H:i:s'),
            'FechaHasta' => null,
            'Activo' => 1,
            'Cantidad' => 1,
            'Bonificacion' => null, 
            'FechaAlta' => date('Y-m-d H:i:s'),
            'FechaBaja' => null,
            'MotivoBaja' => null
        ]);
    }

}