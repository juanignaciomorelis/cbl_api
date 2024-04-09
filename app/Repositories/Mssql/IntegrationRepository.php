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

    public function getIntegrations($queryParams = [])
    {

        $query = Integration::on($this->dbCountry)
            ->with('parameters')
            ->where(['IDUsuario' => $this->userId, 'FechaEliminacion' => null]);
        if($queryParams['integrationType'] ?? null){
            $query->where('Tipo','like', $queryParams['integrationType']);
        }
        $query->orderBy('IDIntegracion', 'ASC');

        return $query;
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