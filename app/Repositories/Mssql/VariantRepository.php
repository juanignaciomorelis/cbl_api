<?php

namespace App\Repositories\Mssql;

use App\Models\Concept;

class VariantRepository
{
    public function getVariants($queryParams){
        $query = Concept::with([
            "variant",
            "attributes",
            ])->whereIn("Tipo",['G', 'V']);

        $query->configQuery($queryParams);

        return $query;
    }

    public function getVariant($id){
        return Concept::with([
            "variant",
            "attributes",
            ])->whereIn("Tipo",['G', 'V'])
            ->where('IDConcepto', $id)->first();                
    }
}