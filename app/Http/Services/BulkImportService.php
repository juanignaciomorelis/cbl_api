<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\BulkImportMongoRepository;
use App\Repositories\Mssql\BulkImportRepository;
use App\Repositories\Redis\BulkImportRedis;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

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

            $this->repository->insertTable($sql);
        }        
    }


    public function running() : bool {
        $redis = new BulkImportRedis;
        return $redis->BulkImportRunning();
    }

    /**
     * Get history from mongo
     *
     * @return LengthAwarePaginator
     */
    public function index(): LengthAwarePaginator
    {
        $query = $this->getHistory();

        if($this->isRunningAndPageOne()) {
            $this->updateFirstRecord($query);
        }
        return $query->paginate(config('bulkimport.limit'));
    }


    /**
     * Get history from mongo
     *
     * @return Collection
     */
    private function getHistory(): Collection
    {
        $mongo = new BulkImportMongoRepository;
        return $mongo->getHistory();
    }

    /**
     * Update the first record in the collection
     *
     * @param Collection $query
     * @return void
     */
    private function updateFirstRecord(Collection $query): void
    {
        if ($query->isNotEmpty()) {
            $query->transform(function ($item, $key) {
                if ($key === 0) {
                    $item['running'] = 'inProgress';
                    $item['date'] = now();
                    $item['log'] = [];
                }
                return $item;
            });
        }
    }

    /**
     * Check if the application is running and page number is one.
     *
     * @return bool
     */
    private function isRunningAndPageOne(): bool
    {
        return $this->running() && (! request()->has('page') || request()->input('page') == 1);
    }
}