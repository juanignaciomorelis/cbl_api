<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;
use App\Jobs\BulkImportProcess;

class BulkImportJobController extends Controller
{
    public function __construct(){
    }
    
    public function createImport(Request $request){
        //public function createImport(VariantRequest $request){
        BulkImportProcess::dispatch(JWTAuth::country(), $request->header(), JWTAuth::id());
    }
}
