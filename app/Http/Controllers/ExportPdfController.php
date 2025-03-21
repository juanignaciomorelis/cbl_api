<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetPdfRequest;
use App\Http\Services\ExportPdfService;
use Carbon\Carbon;

class ExportPdfController extends Controller
{
    private $fileName;
    public function __construct(public ExportPdfService $previewService){
        $this->fileName = 'exportPDF_' . Carbon::now();
    }

    public function export(BudgetPdfRequest $request, $id = null){
        $file = $id ? $this->previewService->preview($id,($request->query())['type'] ?? null)
                    : $this->previewService->bodyPreview($request->all());

        return response()->streamDownload(function() use (&$file) {echo $file;}, $this->fileName, [
            "Content-type" => "application/pdf",
            "Content-Disposition" => "attachment; filename=$this->fileName"
        ]);
    }
}