<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\VariantRequest;
use App\Http\Services\BulkImportService;
use App\Jobs\ProcessBulkImport;
use App\Providers\Addons\Facades\JWTAuth;

class BulkImportController extends Controller
{
    public function __construct(){}
   
    public function createImport(VariantRequest $request){
        ProcessBulkImport::dispatch($request->all(), JWTAuth::country(), $request->header());
        return $request;
    }
}