<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Http\Requests\BudgetPreviewRequest;
use App\Http\Services\PreviewPDFService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PreviewPDFController extends Controller
{
    private $fileName;
    public function __construct(public PreviewPDFService $previewService){
        $this->fileName = 'preview_' . Carbon::now();
    }

    public function preview(Request $request, $id){
        $type = ($request->query())['type'] ?? null;
        if (!is_numeric($type)) throw new ContabiliumException('PREVIEW_INVALID_ID');
        $file = $this->previewService->preview($id,$type);

        return response()->streamDownload(function() use (&$file) {echo $file;}, $this->fileName, [
            "Content-type" => "application/pdf",
            "Content-Disposition" => "attachment; filename=$this->fileName"
        ]);
    }

    public function bodyPreview(BudgetPreviewRequest $request) {
        $file = $this->previewService->bodyPreview($request->all());

        return response()->streamDownload(function() use (&$file) {echo $file;}, $this->fileName, [
            "Content-type" => "application/pdf",
            "Content-Disposition" => "attachment; filename=$this->fileName"
        ]);
    }
}
