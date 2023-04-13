<?php
namespace App\Http\Services;

use App\Repositories\Mssql\ConceptsStockRepository;
use App\Repositories\Mssql\InventariosRepository;

class ConceptStockService extends Service{

    public function __construct(
        public ConceptsStockRepository $repository,
        public InventariosRepository $inventories,
    ){}


    public function createStockConcepts($payload){
        $inventories = $this->inventories->getInventoriesByUser();
        foreach($inventories as $i){
            $conceptStockPayload = [
                "IDConcepto" => $payload->IDConcepto,
                "Reserva" => 0,
                "IDInventario" => $i->IDInventario,
                "StockMinimo" => $payload->StockMinimo,
            ];

            $this->createSql($$this->repository, $conceptStockPayload);
        }
    }
}