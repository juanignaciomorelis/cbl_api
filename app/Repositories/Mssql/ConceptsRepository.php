<?php

namespace App\Repositories\Mssql;

use App\Models\Concept;
use App\Models\ConfigPublishIntegration;
use App\Models\Usuario;
use App\Models\RawsRemoved;
//use App\Models\Scopes\UserScope;
use Carbon\Carbon;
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
    
    public function deleteConcepts($idConcepto){
        
        $query = Concept::query();
        //$query->withoutGlobalScope(UserScope::class); //Para no usar el GlobalScope que trae la id del usuario por defecto
        $concepto = $query->where('IDConcepto', $idConcepto)->first(); //Busca y trae el concepto

        if (!empty($concepto)) {
            //Busca si existe el concepto en la tabla ConfiguracionPublicacionIntegracion
            $query = ConfigPublishIntegration::query();
            $search = $query->where('IDConcepto', $idConcepto)->get();

            if (!empty($search)) {
                //Borrado logico del concepto en la tabla ConfiguracionPublicacionIntegracion
                $update = ConfigPublishIntegration::where('IDConcepto', $idConcepto)->update(['IDConcepto' => null]);
                
                //Guarda el historial en RawsEliminados
                $raws = new RawsRemoved();
                $raws->IDUsuario = $concepto->IDUsuario;
                $raws->Tipo = 'Conceptos';
                $raws->ReferenciaId = $concepto->IDConcepto;
                $raws->ReferenciaText = $concepto->Codigo;
                $raws->Fecha = Carbon::now();
                $raws->save();
                
                //Generar a futuro la parte del borrado de foto del concepto
                //$archivo = $concepto->Foto;
                
                $concepto->delete(); //Elimina el concepto
                
                return TRUE;
            }
            
        }else {
            return FALSE;
        }
        
    }
    
}