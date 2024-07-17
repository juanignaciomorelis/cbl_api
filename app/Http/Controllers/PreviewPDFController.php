<?php

namespace App\Http\Controllers;

use App\Http\Services\PreviewPDFService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PreviewPDFController extends Controller
{
    private $fileName;
    public function __construct(public PreviewPDFService $conceptService){
        $this->fileName = 'budget_' . Carbon::now();
    }

    public function preview(Request $request){
        $file = $this->conceptService->preview();

        return response()->streamDownload(function() use (&$file) {echo $file;}, $this->fileName, [
            "Content-type" => "application/pdf",
            "Content-Disposition" => "attachment; filename=$this->fileName"
        ]);
    }
}
