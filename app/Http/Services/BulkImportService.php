<?php

namespace App\Http\Services;

use App\Imports\CsvImport;
use Maatwebsite\Excel\Facades\Excel;

class BulkImportService extends Service
{
    public function store($payload){
        $csv = Excel::toArray(new CsvImport, $payload);
        return response()->json($csv, 200);
    }

}