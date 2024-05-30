<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Jobs\BulkImportProcess;
use App\Providers\Addons\Facades\JWTAuth;

class BulkImportJobController extends Controller
{    
    public function createImport(Request $request){
        BulkImportProcess::dispatch($request->bearerToken(), JWTAuth::id(), JWTAuth::country(), JWTAuth::emailJwt()); //Job
    }
}
