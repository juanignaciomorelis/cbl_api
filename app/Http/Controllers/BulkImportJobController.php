<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Jobs\BulkImportProcess;

class BulkImportJobController extends Controller
{    
    public function createImport(Request $request){
        BulkImportProcess::dispatch($request->header()); //Job
    }
}
