<?php

namespace App\Http\Services;

use App\Repositories\Mssql\LogMassiveProcessRepository;

class LogMassiveProcessService
{

    private int $userId;
    private string $dbCountry;

    public function __construct(int $userId, string $dbCountry) {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }


    public function startProcess(int $integrationId, string $processType, string $detail)
    {
        $logMassiveProcessRepo = new LogMassiveProcessRepository($this->userId, $this->dbCountry);
        $currentDateSubstractDays = date('Y-m-d H:i:s', strtotime('-6 hours', strtotime(date('Y-m-d H:i:s'))));

        if($integrationId > 0) {
            $log = $logMassiveProcessRepo->getLogByIntegrationId($integrationId);
        } else {
            $log = $logMassiveProcessRepo->getLogByProcessType($processType);
        }

        if($log && $log->Inicio < $currentDateSubstractDays) {
            $log->update([
                'Fin' => now()
            ]);
        } else {
            var_dump('Hay otra acción similar a la que está intentando realizar para esta cuenta, que aún se encuentra pendiente. Por favor, aguarde a que esta finalice.');
        }

        return $logMassiveProcessRepo->create($integrationId, $processType, '');
    }


    public function endProcess()
    {

    }

}