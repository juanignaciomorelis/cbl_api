<?php
namespace App\Repositories\Mssql;

use App\Models\ConceptStock;
use Illuminate\Support\Facades\DB;

class ConceptsStockRepository{
    
    public function getStockByConcept($concept){
        return ConceptStock::where('IDConcepto', $concept);
    }

    public function getTotalStock($concept){
        $reservoir = $this->getStockByConcept($concept->IDConcepto)->get('Reserva')->sum('Reserva');
        $stock = $concept->stock()->with('inventory')->get()->sum(fn($stock) => $stock->inventory->Activo == 1 ? $stock->Stock : 0);
        
        return ["stock" => $stock, "reservoir" => $reservoir];
    }

    public function updateAllStocksByConcepts(array $ids){
        return ConceptStock::whereIn('IDConcepto', $ids)
                            ->update([
                                'Stock' => DB::raw("CASE WHEN Stock > 0 THEN 0 ELSE Stock END"),
                                'StockMinimo' => DB::raw("CASE WHEN StockMinimo > 0 THEN NULL ELSE StockMinimo END"),
                                'Reserva' => DB::raw("CASE WHEN Reserva > 0 THEN 0 ELSE Reserva END"),
                            ]);
    }
}