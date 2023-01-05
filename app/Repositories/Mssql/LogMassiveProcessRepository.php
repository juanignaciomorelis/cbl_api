<?php

namespace App\Repositories\Mssql;

use App\Models\LogMassiveProcess;

class LogMassiveProcessRepository
{   
    private int $userId;
    private string $dbCountry;

    public function __construct(int $userId, $dbCountry)
    {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }


    public function create(int $integrationId, string $processType, string $details='') {
        
        $integrationId = $integrationId > 0 ? $integrationId  : null;

        return LogMassiveProcess::on($this->dbCountry)->create([
            'IDUsuario' => $this->userId,
            'IDIntegracion' => $integrationId,
            'Proceso' => $processType,
            'Inicio' => now(),
            'Detalle' => $details
        ]);
    }

    public function getLogByIntegrationId(int $integrationId) {

        return LogMassiveProcess::on($this->dbCountry)->where([
            'IDUsuario' => $this->userId,
            'IDIntegracion' => $integrationId,
            'Fin' => null
        ])->first();
    }

    public function getLogByProcessType(string $processType) {

        return LogMassiveProcess::on($this->dbCountry)->where([
            'IDUsuario' => $this->userId,
            'Proceso' => $processType,
            'Fin' => null
        ])->first();
    }


    public function getLastUpdateChageType()
    {
        return LogMassiveProcess::on($this->dbCountry)->select(['Inicio'])
            ->where([
                ['IDUsuario', $this->userId],
                ['Proceso', 'ActualizarTipoDeCambioGlobal']
            ])
            ->orderBy('Inicio', 'DESC')
            ->first();
    }
}