<?php

namespace App\Http\Services;

use App\Imports\CsvImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Services\VariantService;
use Illuminate\Support\Facades\Redis;

class BulkImportService extends Service
{
    public function __construct(public VariantService $variantService){}
    
    public function store($payload){
        $csv = Excel::toArray(new CsvImport, $payload['file']);
        unset($payload['file']);
        return response()->json($payload, 200);
    }
    
    public function create($payload, $country, $userId) {

        //Inicio de la bandera en redis [userId][status]
        Redis::connection($country)->hSet('job_notify', $userId, json_encode(['status' => 0]));
        
        //Procesamiento del array (conceptoS con variantes)

        //Ejecucion de los metodos de guardado/edicion
        $status[] = $this->variantService->store($payload, 1);

        //Final de la bandera redis [userId][status]
        Redis::connection($country)->hSet('job_notify', $userId, json_encode(['status' => 1]));

        return $status;
    }
    
}