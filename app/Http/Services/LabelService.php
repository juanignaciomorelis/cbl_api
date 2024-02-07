<?php

namespace App\Http\Services;

use App\Repositories\Mssql\LabelRepository;

class LabelService extends Service
{
    function __construct(public LabelRepository $label){
    }

    function makePDF($payload){
        return $this->label->createPDF($payload);
    }

}
