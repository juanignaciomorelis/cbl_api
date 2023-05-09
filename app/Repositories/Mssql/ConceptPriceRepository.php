<?php
namespace App\Repositories\Mssql;

use App\Models\ConceptPrice;

class ConceptPriceRepository{

    public function __construct(){}

    public function getConceptPrice($id){
        return ConceptPrice::with(['listPrice', 'concept'])
            ->whereConcept($id)
            ->whereHas('listPrice', fn($q) => $q->where('AutoLista', 1))
            ->get();
    }
}