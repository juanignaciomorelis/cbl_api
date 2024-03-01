<?php

namespace App\Http\Controllers;

use App\Http\Requests\LabelRequest;
use App\Http\Services\LabelService;
use Carbon\Carbon;

class LabelsController extends Controller
{
    private $fileName;
    public function __construct(public LabelService $label){
        $this->fileName = 'labels_' . Carbon::now();
    }
    
    /*public function label(LabelRequest $request){
       //return $this->label->store($request->all());

        $p = $this->label->store($request->all());
        return response()->streamDownload(function () use (&$p) {echo $p;}, "ttt.pdf", [
            "Content-type" => "application/pdf",
            "Content-Disposition" => "attachment; filename=ttt.pdf",
        ]);
    }*/
    
    public function create(LabelRequest $request) {
        $file = $this->label->store($request->all());
        //TODO: Modificar este responde para optimizarlo
        return response()->streamDownload(function() use (&$file) {echo $file;}, $this->fileName, [
            "Content-type" => "application/pdf",
            "Content-Disposition" => "attachment; filename=$this->fileName"
        ]);
    }

    public function getUserLabelConfig(){
        $json = $this->label->getUserLabelConfig();
        
        return response()->json($json,200);
    }
}
