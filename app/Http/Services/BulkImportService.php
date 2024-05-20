<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\BulkImportMongoRepository;
use App\Repositories\Mssql\BulkImportRepository;
use App\Repositories\Redis\BulkImportRedis;
use Illuminate\Database\Eloquent\Collection;

class BulkImportService extends Service
{
    public function __construct(public BulkImportRepository $repository){       
    }


    public function store($payload){
        if($this->running()) throw new ContabiliumException('BULK_IMPORT_RUNNING');
        unset($payload['file']);

        if(!$this->repository->createTable()){
            $this->repository->dropTable();
            $this->repository->createTable();
        }

        $this->import($payload);

        return response()->json($payload, 200);
    }


    private function import($concepts){
        foreach ($concepts as $payload){
            //$child = $payload['SKU variante'] ? 1 : 0; 

            $sql = [
                'IDUsuario' => (int)JWTAuth::id(),
                'Nombre' => $payload['Nombre'],
                'Codigo' => $payload['SKU'],
                'Descripcion' => $payload['descripción'],
                'PrecioUnitario' => (float)$payload['precio unitario'],
                'Observaciones' => $payload['observaciones'],
                'Iva' => (int)$payload['tipo de iva'],
                'Tipo' => $payload['Tipo'],
                'Estado' => $payload['Estado'],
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
                'AplicaRG5329' => isset($payload['RG 5329-2023']) ?  $payload['RG 5329-2023'] : null,
                'Foto' => $payload['Url Imagen'],
                
                //Datos de Variante
                'CodigoVariante' => $payload['SKU variante'] ?? null,
                'NombreVariante' => $payload['Nombre de variante'] ?? null,
                'Atributo1' => $payload['Atributo 1'] ?? null,
                'ItemAtributo1' => $payload['Variante de atributo 1'] ?? null,
                'Atributo2' => $payload['Atributo 2'] ?? null,
                'ItemAtributo2' => $payload['Variante de atributo 2'] ?? null,
            ];

            $this->repository->insetrTable($sql);
        }        
    }


    public function running() : bool {
        $redis = new BulkImportRedis;
        return $redis->BulkImportRunning();
    }


    public function index(){
        $mongo = new BulkImportMongoRepository;
        $query = $mongo->getHistory();

        if($this->running() && (request()->input('page', 1) || request()->input('page', null))){
           if ($first = $query->first()) $first['running'] = 'inProgress';
        }

        return $query->paginate(config('bulkimport.limit'));
    }


    public function importView(){
        dd($this->repository->getTable());
    }

}