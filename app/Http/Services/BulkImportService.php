<?php

namespace App\Http\Services;

use App\Imports\CsvImport;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BulkImportRepository;
use Maatwebsite\Excel\Facades\Excel;
use Exception;

class BulkImportService extends Service
{
    public function __construct(public BulkImportRepository $repository){       
    }

    public function store($payload){
        //$csv = Excel::toArray(new CsvImport, $payload['file']);
        unset($payload['file']);

        try {
            $this->repository->createTable();
        } catch (Exception $e) {
            if((bool)strpos($e->getMessage(),'is already an object named')){
                $this->repository->dropTable();
                $this->repository->createTable();
            }
        }
        
        $this->validation($payload);

        return response()->json($payload, 200);
    }

    private function validation($concept){
        $newPayload = [];
        $quantity = count($concept);

        foreach ($concept as $payload){
            $child = $payload['Tipo'] == "P" ? 1 : 0; 

            $sql = [
                'IDConceptoAtributo' => 0,
                'IDConcepto' => 0,
                'IDUsuario' => (int)JWTAuth::id(),
                'IDConceptoPadre' => 0,
                'Nombre' => $payload['Nombre'],
                'Codigo' => $child ? $payload['Cod SKU agrupador'] : $payload['SKU variante'],
                'Descripcion' => $payload['descripcion'],
                'PrecioUnitario' => (float)$payload['precio unitario'],
                'Observaciones' => $child ? $payload['Observaciones de variante'] : $payload['observaciones'],
                'Iva' => (int)$payload['tipo de iva'],
                'Tipo' => $payload['Tipo'],
                'CostoInterno' => (float)$payload['costo interno'],
                'StockMinimo' => (float)$payload['stock minimo'],
                'CodigoOEM' => $payload['cod oem'] ,
                'Rentabilidad' =>(float)$payload['rentabilidad'] ,
                'CodigoBarras' => $payload['codigo de barra'] ,
                'IDRubro' => 0 ,
                'IDSubRubro' => 0 ,
                'IDPlanDeCuentaVentas' => null ,
                'IDPlanDeCuentaCompras' => null,
                'IDMoneda' => 0,
                'IDPlanDeCuentaMercaderia' =>null,
                'CodigoProveedor' => $payload['proveedor origen'] ,
                'AplicaRG5329' => isset($payload['alcanzado rg']) ?  $payload['alcanzado rg'] : null,
                'IDAtributo1' => 0,
                'IDItemAtributo1' => 0,
                'IDAtributo2' => 0,
                'IDItemAtributo2' => 0,
            ];

            $this->repository->insetrTable($sql);
        }        
    }

}