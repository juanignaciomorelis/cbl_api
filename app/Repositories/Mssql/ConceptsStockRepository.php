<?php
namespace App\Repositories\Mssql;

use App\Models\ConceptStock;

class ConceptsStockRepository extends ConceptStock{

    public function __construct(){
        parent::__construct();
    }
    
    public function getStockByConcept($concept){
        return ConceptStock::where('IDConcepto', $concept);
    }

    public function getTotalStock($concept){
        $reservoir = $this->getStockByConcept($concept->IDConcepto)->get('Reserva')->sum('Reserva');
        $stock = $concept->stock->sum(fn($stock) => $stock->inventory->Activo == 1 ? $stock->Stock : 0);

        return ["stock" => $stock, "reservoir" => $reservoir];
    }

}
