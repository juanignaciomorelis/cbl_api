<?php

namespace App\Http\Services;

use App\Repositories\Mssql\LabelRepository;

class LabelService extends Service
{
    function __construct(public LabelRepository $label){
    }

    public function store($payload){
        return $this->label->makePDF($payload);
    }
}
