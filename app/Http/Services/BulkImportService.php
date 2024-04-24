<?php

namespace App\Http\Services;

use App\Http\Services\VariantService;

class BulkImportService extends Service
{
    public function __construct(public VariantService $variantService){}
    
    public function create($payload) {

        //Inicio de la bandera en redis [userId][status]
        
        //Procesamiento del array (conceptoS con variantes)

        //Ejecucion de los metodos de guardado/edicion
        $this->variantService->store($payload);
        
        //Final de la bandera redis [userId][status]
        
    }
}