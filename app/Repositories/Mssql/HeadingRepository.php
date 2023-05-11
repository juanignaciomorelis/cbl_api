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

        $query = $this->configQuery($query, $queryParams);
        $query->active();

        return $query;
    }

    
}