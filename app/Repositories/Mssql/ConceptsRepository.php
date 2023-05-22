<?php

namespace App\Repositories\Mssql;

use Carbon\Carbon;
use App\Models\Concept;
use App\Models\Usuario;
use App\Models\RawsRemoved;
use Illuminate\Support\Arr;
//use App\Models\Scopes\UserScope;
use Illuminate\Support\Facades\DB;
use App\Exceptions\ContabiliumException;
use App\Models\ConfigPublishIntegration;


class ConceptsRepository {

    public function getConcepts($queryParams){
        $query = Concept::query();

        $query->configQuery($queryParams);
        
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);
            
        $query->when($queryParams["type"] ?? null, fn($q) => $q->whereType(explode(",",$queryParams["type"])));

        $query->when($queryParams["currency"] ?? null, fn($q) => $q->where('IDMoneda', $queryParams["currency"]));

        $query->when(!Arr::exists($queryParams,'select') , 
            fn($q) => $q->with('combo')
        );
        return $query;
    }

    public function getConcept($id){
        $concept =  Concept::find($id);
        if($concept) return $concept;
        throw new ContabiliumException('ENTITY_NOT_FOUND');
    }
    public function getConceptWithRelations($id){
        $concept =  Concept::with(['combo', 'stock', 'stock.inventory'])->find($id);
        if($concept) return $concept;
        throw new ContabiliumException('ENTITY_NOT_FOUND');
    }

    public function duplicateCode($code, $id){
        return Concept::duplicateSku($code)->where('IDConcepto', '<>', $id)->first();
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