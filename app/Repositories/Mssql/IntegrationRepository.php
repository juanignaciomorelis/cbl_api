<?php

namespace App\Repositories\Mssql;

use App\Models\Integration;
use Carbon\Carbon;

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
            'IDIntegracion' => $integrationId,
            'IDUsuario' => $this->userId,
            'FechaEliminacion' => null
        ])->get();
    }

    public function getConfiguration($id)
    {
        $query = Integration::on($this->dbCountry)
            ->with(['configuration','parameters'])
            ->where([
                'IDIntegracion' => $id,
                'IDUsuario' => $this->userId,
                'FechaEliminacion' => null
            ]);

        return $query;
    }

    public function inactivateIntegration($ids){
        if (!is_array($ids)) $ids = [$ids];

        $query = Integration::on($this->dbCountry)
            ->where('IDusuario', $this->userId)
            ->whereIn('IDIntegracion', $ids);

        return $query->update(['FechaEliminacion' => Carbon::now()]);
    }

}