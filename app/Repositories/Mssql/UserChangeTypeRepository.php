<?php

namespace App\Repositories\Mssql;

use App\Models\TipoDeCambioUsuario;

class UserChangeTypeRepository
{   

    private int $userId;
    private string $dbCountry; 

    public function __construct(int $userId, $dbCountry)
    {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }


    public function getLastChangeType($currencyId): ?TipoDeCambioUsuario
    {
        return TipoDeCambioUsuario::on($this->dbCountry)->where([
            'IDUsuario' => $this->userId,
            'IDMoneda' => $currencyId,
        ])->orderBy('IDTipoDeCambioUsuario', 'desc')->first();
        var_dump('llegue');
        exit;
    }

    public function create(int $currencyId, float $changeTypeValue): ?TipoDeCambioUsuario
    {
        return TipoDeCambioUsuario::on($this->dbCountry)->create([
            'IDUsuario' => $this->userId,
            'IDMoneda' => $currencyId,
            'Fecha' => now(),
            'Valor' => $changeTypeValue
        ]);
    }

}