<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkImportRequest;
use App\Http\Resources\Collection\BulkImportCollection;
use App\Http\Services\BulkImportService;
use Illuminate\Http\Request;

class BulkImportController extends Controller
{
    public function __construct(public BulkImportService $bulkImportService){}
    
    public function store(BulkImportRequest $request){
        return $this->bulkImportService->store($request->all());
    }


    public function running(){
        return response()->json($this->bulkImportService->running(), 200);
    }


    public function index(){
        $history = $this->bulkImportService->index();
        return new BulkImportCollection($history);
    }


    public function importView(){
        return $this->bulkImportService->importView();
    }
}