<?php

namespace App\Repositories\Mssql;

use App\Models\Integration;

class IntegrationRepository
{   
    private $userId;
    private string $dbCountry;

    public function __construct($userId, $dbCountry)
    {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function getIntegrations()
    {
        return Integration::on($this->dbCountry)
            ->where([
            'IDUsuario' => $this->userId,
            'FechaEliminacion' => null
        ])->get();
    }

    public function getIntegration(int $integrationId)
    {
        return Integration::on($this->dbCountry)
            ->where([
            'IDIntegration' => $integrationId,
            'IDUsuario' => $this->userId,
            'FechaEliminacion' => null
        ])->get();
    }

}