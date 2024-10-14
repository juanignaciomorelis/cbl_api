<?php
namespace App\Repositories\Mssql;

use App\Models\ConceptStock;
use App\Models\Inventario;

class ConceptsStockRepository{
    
    public function getStockByConcept($concept){
        return ConceptStock::where('IDConcepto', $concept);
    }

    public function getTotalStock($concept){
        $reservoir = $this->getStockByConcept($concept->IDConcepto)->get('Reserva')->sum('Reserva');
        $stock = $concept->stock()->with('inventory')->get()->sum(fn($stock) => $stock->inventory->Activo == 1 ? $stock->Stock : 0);
        
        return ["stock" => $stock, "reservoir" => $reservoir];
    }

    public function updateAllStocksByConcepts(array $ids) {
        return ConceptStock::whereIn('IDConcepto', $ids)
                           ->update(['Stock' => 0, 'StockMinimo' => null, 'Reservado' => 0]);
    }
}