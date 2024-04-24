<<<<<<< HEAD
<?php

namespace App\Http\Services;

use App\Imports\CsvImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Services\VariantService;

class BulkImportService extends Service
{
    public function __construct(public VariantService $variantService){}
    
    public function store($payload){
        $csv = Excel::toArray(new CsvImport, $payload['file']);
        unset($payload['file']);
        return response()->json($payload, 200);
    }
    
    public function create($payload) {

        //Inicio de la bandera en redis [userId][status]
        
        //Procesamiento del array (conceptoS con variantes)

        //Ejecucion de los metodos de guardado/edicion
        $this->variantService->store($payload);
        
        //Final de la bandera redis [userId][status]
        
    }
}