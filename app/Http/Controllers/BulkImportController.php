<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\VariantRequest;
use App\Http\Requests\BulkImportRequest;
use App\Http\Services\BulkImportService;
use App\Providers\Addons\Facades\JWTAuth;
use App\Jobs\ProcessBulkImport;

class BulkImportController extends Controller
{
    public function __construct(public BulkImportService $bulkImportService){}
    
    public function store(BulkImportRequest $request){
        return $this->bulkImportService->store($request->all());
    }
   
    //public function createImport(Request $request){
    public function createImport(VariantRequest $request){
        ProcessBulkImport::dispatch($request->all(), JWTAuth::country(), $request->header(), JWTAuth::id());
    }
}
