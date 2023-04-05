<?php 
namespace App\Repositories\Mssql;

use App\Models\Concept;
use Illuminate\Support\Arr;

class ConceptsRepository extends Concept{
    
    public function getConcepts($queryParams){
        $query = Concept::query();

        $query = $this->configQuery($query, $queryParams);

        //if we dont need some id, we set this config
        $query->when($queryParams['distinct'] ?? null,
            fn($q) => $q->whereNotIn('IDConcepto', explode(",",$queryParams['distinct']))
        );

        $query->when(!Arr::exists($queryParams,'select') , 
            fn($q) => $q->with('combo')
        );
        
        return $query;
    }
}