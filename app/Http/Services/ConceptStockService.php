<?php
namespace App\Http\Services;

use App\Models\ConceptStock;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\ConceptsStockRepository;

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

            Transactions::createSql(new ConceptStock(), $conceptStockPayload);
        }
    }
}