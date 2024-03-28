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

    public function getIntegrations($queryParams)
    {
        $query = Integration::on($this->dbCountry)
            ->where(['FechaEliminacion' => null])->get();
        if($queryParams['integrationType'] ?? null){
            $query->where('TipoIntegracion', $queryParams['integrationType']);
        }
//        $query->orderBy('IDIntegracion', 'ASC');
//        $query->configQuery($queryParams);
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