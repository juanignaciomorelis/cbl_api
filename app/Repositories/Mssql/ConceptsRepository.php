<?php

namespace App\Repositories\Mssql;

use App\Models\Concept;

use App\Models\ConfigPublishIntegration;
use App\Models\Usuario;
use App\Models\Scopes\UserScope;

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