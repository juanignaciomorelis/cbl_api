<?php

namespace App\Repositories\Mssql;

use App\Models\Concept;
use App\Models\ConfigPublishIntegration;
use App\Models\Usuario;
use App\Models\Scopes\UserScope;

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
        
        $query = Concept::query();
        //$query->withoutGlobalScope(UserScope::class);
        
        $query->where('IDConcepto', 72690);
        
        dd($query->get());
        exit;
        if (!empty($query)) {
            $search = ConfigPublishIntegration::where('IDConcepto', $queryParams['idConcepto'])->first();
            dd($search);
            if (!empty($search)) {
                $update = ConfigPublishIntegration::where('IDConcepto', $queryParams['idConcepto'])->update(['IDConcepto' => null]); //Observar esta transaccion
                dd($update);
            }
            
        }
        
    }
    
}