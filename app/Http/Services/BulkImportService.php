<?php

namespace App\Http\Services;

use App\Imports\CsvImport;
use Maatwebsite\Excel\Facades\Excel;

class BulkImportService extends Service
{
    public function store($payload){
        dd(Excel::import(new CsvImport, $payload));
        return Excel::import(new CsvImport, $payload);
    }

}