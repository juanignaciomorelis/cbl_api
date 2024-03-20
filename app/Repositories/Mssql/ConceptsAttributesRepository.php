<?php

namespace App\Repositories\Mssql;
use App\Models\ConceptsAttributes;


class ConceptsAttributesRepository
{
    public function getByIdAttribute(int $id){
        return ConceptsAttributes::where('IDAtributo', $id)->get();
    }

    public function getsByIdsItemAttribute(array $id){
        return ConceptsAttributes::whereIn('IDItemsAtributo', $id)->first();        
    }

    public function getByIdItemAttribute(int $id){
        return ConceptsAttributes::where('IDItemsAtributo', $id)->first();
    }
}