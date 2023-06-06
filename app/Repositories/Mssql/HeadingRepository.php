<?php

namespace App\Repositories\Mssql;

use App\Models\Heading;

use Illuminate\Support\Arr;


class HeadingRepository extends Heading{
    public function __construct(){
        parent::__construct();
    }

    
    public function getHeadings($queryParams){
        $query = Heading::query();
        $query = $query->configQuery($queryParams);
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);

        return $query;
    }

    
    public function getSubHeagins($queryParams, int $id)
    {
        $query = Heading::where('IDRubroPadre', $id);

        $query = $query->configQuery($queryParams);
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);
            
        return $query;
    }
}