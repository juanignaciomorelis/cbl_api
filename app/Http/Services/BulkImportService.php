<?php

namespace App\Http\Services;

use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BulkImportRepository;

class BulkImportService extends Service
{
    public function __construct(public BulkImportRepository $repository){       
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
}