<?php
namespace App\Models;

use Illuminate\Support\Arr;
use Illuminate\Database\Eloquent\Model;

class MasterModel extends Model{
    
    public function scopeSearch($query, $search){
        return $query->where('Nombre', 'like', "%{$search}%");
    }

    public function scopeSetSelect($query, $select){
        return $query->select($select);
    }

    public function scopeDistinct($query, $distinct){
        $distinct = explode(":",$distinct);
        return $query->whereNotIn($distinct[0], explode(",",$distinct[1]));
    }

    public function configQuery($query, $queryParams){
        
        //search call an scope to set who whant search
        $query->when($queryParams['search'] ?? null,
            fn($q) => $q->search($queryParams['search'])
        );
        
        //select define with an scope what columns of the database we need
        $query->when($queryParams['select'] ?? null, 
            fn($q) => $q->setSelect(
                explode(',',$queryParams['select'])
            )
        ); 

        //if we dont need some id, we set this config
        $query->when($queryParams['distinct'] ?? null,
            fn($q) => $q->distinct($queryParams['distinct'])
        );
    
        //if we don't have a pagination configuration and we have a limit set, we define the limit
        $query->when($queryParams['limit'] ?? null && filter_var($queryParams['limit'], FILTER_VALIDATE_INT) && !Arr::exists($queryParams,'paginate'), 
            fn($q) => $q->limit($queryParams['limit'])
        );

        return $query;
    }
}