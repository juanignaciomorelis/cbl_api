<?php
namespace App\Http\Services;

use App\Models\Inventario;
use App\Models\ConceptStock;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\ConceptsStockRepository;
use PhpParser\Builder\Trait_;

class ConceptStockService extends Service{

    public function __construct(
        public ConceptsStockRepository $repository,
        public InventariosRepository $inventories,
    ){}

    public function createStockConcepts($concept, $payloadStock){
        
        foreach ($payloadStock as $stock) {
            
            if(!($stock['inventary'] ?? null)) continue;
            if(!$inventary = Inventario::find($stock['inventary'])) continue;
            
            $conceptStockPayload = [
                "IDConcepto" => $concept->IDConcepto,
                "Stock" => $stock['stock'] ?? 0,
                "Reserva" => 0,
                "IDInventario" => $inventary->IDInventario,
                "StockMinimo" => $concept->StockMinimo,
            ];
            Transactions::updateOrCreateSql(
                entity : ConceptStock::class,
                params: [
                    "IDConcepto" => $concept->IDConcepto,
                    "IDInventario" => $inventary->IDInventario
                ],
                payload: $conceptStockPayload
            );
        }
    }

    public function createZeroStock($concept){
        $inventaries = Inventario::where('IDUsuario', JWTAuth::id())->get();

        foreach($inventaries as $inventary){
            $conceptStockPayload = [
                "IDConcepto" => $concept->IDConcepto,
                "Stock" => 0,
                "Reserva" => 0,
                "IDInventario" => $inventary->IDInventario,
                "StockMinimo" => $concept->StockMinimo,
            ];
            Transactions::createSql(new ConceptStock(), $conceptStockPayload);
        }
    }

    public function updateComboStock($conceptId){
        $inventaries = Inventario::where('IDUsuario', JWTAuth::id())->get();
        foreach($inventaries as $inventary){
            Transactions::runProcedure("exec dbo.ActualizarStockComboPorInventario ?,? ", [$conceptId, $inventary->IDInventario]);
        }
    }
}