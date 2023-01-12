<?php

namespace App\Repositories\Mssql;

use App\Models\TipoDeCambioGlobalUsuario;

class UserGlobalChangeTypeRepository
{   

    private int $userId;
    private string $dbCountry; 

    public function __construct(int $userId, $dbCountry)
    {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function create(float $changeTypeValue)
    {
        return TipoDeCambioGlobalUsuario::on($this->dbCountry)->create([
            'IDUsuario' => $this->userId,
            'Fecha' => now(),
            'Valor' => $changeTypeValue
        ]);
    }

}