<?php 
namespace App\Repositories\Mssql;

use App\Models\Concept;
class ConceptsRepository extends Concept{
    
    public function getConcepts($queryParams){
        $query = Concept::query();

        $query->when($queryParams['search'] ?? null, fn($q) => $q->search($queryParams['search']));

        $query->when($queryParams['select'] ?? null, fn($q) => $q->setSelect(
            explode(',',$queryParams['select']))
        );
        //ojo con el paginado si llega
        $query->when(count($queryParams) == 0 , fn($q) => $q->with('combo'));

        $query->limit(15);


        dd($query->toSql());
        return $query;
    }
    
    public function deleteConcepts($queryParams){
        
    }
}