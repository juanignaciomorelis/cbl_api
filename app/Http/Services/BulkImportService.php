<?php

namespace App\Http\Services;

use App\Imports\CsvImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BulkImportRepository;
use App\Http\Services\VariantService;
use Illuminate\Support\Facades\Redis;

class BulkImportService extends Service
{
    public function __construct(public BulkImportRepository $repository, public VariantService $variantService){       
    }


    public function store($payload){
        //$csv = Excel::toArray(new CsvImport, $payload['file']);
        unset($payload['file']);

        $this->repository->createTable();

        $this->import($payload);

        return response()->json($payload, 200);
    }


    private function import($concepts){
        foreach ($concepts as $payload){
            $child = in_array($payload['Tipo'], ['P','S']) ? 1 : 0; 

            $sql = [
                'IDUsuario' => (int)JWTAuth::id(),
                'Nombre' => $payload['Nombre'],
                'NombreVariante' => $payload['Nombre de variante'],
                'CodigoPadre' => $payload['Cod SKU agrupador'],
                'Codigo' => $payload['SKU variante'],
                'Descripcion' => $payload['descripcion'],
                'PrecioUnitario' => (float)$payload['precio unitario'],
                'Observaciones' => $child ? $payload['Observaciones de variante'] : $payload['observaciones'],
                'Iva' => (int)$payload['tipo de iva'],
                'Tipo' => $payload['Tipo'],
                'CostoInterno' => (float)$payload['costo interno'],
                'StockMinimo' => (int)$payload['stock minimo'],
                'CodigoOEM' => $payload['cod oem'] ,
                'Rentabilidad' =>(float)$payload['rentabilidad'] ,
                'CodigoBarras' => $payload['codigo de barra'] ,
                'Rubro' => $payload['Rubro'] ,
                'SubRubro' => $payload['Subrubro'] ,
                'PlanDeCuentaVentas' => $payload['cuentas venta'] ?? null,
                'PlanDeCuentaCompras' => $payload['cuentas compra'] ?? null,
                'PlanDeCuentaMercaderia' =>$payload['cuentas mercaderia'] ?? null,
                'Moneda' => $payload['Moneda'],
                'CodigoProveedor' => $payload['proveedor origen'] ,
                'AplicaRG5329' => isset($payload['alcanzado rg']) ?  $payload['alcanzado rg'] : null,
                'Atributo1' => $payload['Atributo 1'],
                'ItemAtributo1' => $payload['Variante de atributo 1'],
                'Atributo2' => $payload['Atributo 2'],
                'ItemAtributo2' => $payload['Variante de atributo 2'],
            ];

            $this->repository->insetrTable($sql);
        }        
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