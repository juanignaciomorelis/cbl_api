<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetPdfRequest;
use App\Http\Services\ExportPdfService;

class ExportPdfController extends Controller
{
    public function __construct(public ExportPdfService $previewService){
    }

    public function export(BudgetPdfRequest $request, $id = null){
        $file = $id ? $this->previewService->preview($id,($request->query())['type'] ?? null)
                    : $this->previewService->bodyPreview($request->all());

        $budgetData = $id ?? $request->all();

        $fileName = $this->previewService->fileName($budgetData);

        return response()->streamDownload(function() use (&$file) {echo $file;}, $fileName, [
            "Content-type" => "application/pdf",
            "Content-Disposition" => "attachment; filename=$fileName"
        ]);
    }
}