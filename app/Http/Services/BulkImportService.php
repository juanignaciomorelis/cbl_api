<?php

namespace App\Http\Services;

use App\Imports\CsvImport;
use Maatwebsite\Excel\Facades\Excel;

class BulkImportService extends Service
{
    public function store($payload){
        return Excel::import(new CsvImport, $payload);
    }

}