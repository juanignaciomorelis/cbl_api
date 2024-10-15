<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkImportRequest;
use App\Http\Services\BulkImportService;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;

class BulkImportController extends Controller
{
    public function __construct(public BulkImportService $bulkImportService){
        throw_if(JWTAuth::hasPlan(['Prueba', 'Freemium']), new ContabiliumException('UNAUTHORIZED'));
    }
    
    public function store(BulkImportRequest $request){
        return $this->bulkImportService->store($request->all());
    }

    public function running(){
        return response()->json($this->bulkImportService->running(), 200);
    }

    public function index(){
        return $this->bulkImportService->index();
    }

    public function view(Request $request){
        return $this->bulkImportService->getView($request->query());
    }
}