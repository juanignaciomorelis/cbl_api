<?php

namespace App\Repositories\Mssql;
use App\Models\ConceptsAttributes;


class ConceptsAttributesRepository
{
    public function getByIdAttribute(int $id){
        return ConceptsAttributes::where('IDAtributo', $id)->get();
    }
}