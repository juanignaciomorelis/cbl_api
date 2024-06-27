<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Jobs\BulkImportProcess;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
use App\Repositories\Redis\BulkImportRedis;

class BulkImportJobController extends Controller
{
    public function __construct(){
        if(!(JWTAuth::hasRole('CUSTOMERS_SALES') || JWTAuth::hasPermission([38,39,46])) || JWTAuth::hasPlan("Basic"))
            throw new ContabiliumException('UNAUTHORIZED');

        if((new BulkImportRedis)->getError()) throw new ContabiliumException('BULK_IMPORT_WHIT_ERRORS');
    }

    public function createImport(Request $request){
        BulkImportProcess::dispatch($request->bearerToken(), JWTAuth::id(), JWTAuth::country(), JWTAuth::emailJwt()); //Job
    }
}
