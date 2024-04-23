<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkImportRequest;
use App\Http\Services\BulkImportService;
use Illuminate\Http\Request;

class BulkImportController extends Controller
{
    public function __construct(public BulkImportService $bulkImportService){
        //if(!JWTAuth::hasRole(2) || !JWTAuth::hasPermission([38,39])) throw new ContabiliumException('UNAUTHORIZED');
    }
    
    public function store(BulkImportRequest $request){
        return $this->bulkImportService->store($request->all());
    }
}
