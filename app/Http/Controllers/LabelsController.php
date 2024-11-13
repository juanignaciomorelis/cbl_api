<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Http\Requests\LabelRequest;
use Illuminate\Http\Request;
use App\Http\Services\LabelService;
use Carbon\Carbon;
use App\Providers\Addons\Facades\JWTAuth;

class LabelsController extends Controller
{
    private $fileName;
    public function __construct(public LabelService $label){
        throw_if(JWTAuth::hasPlan('Freemium'), new ContabiliumException('UNAUTHORIZED'));
        $this->fileName = 'labels_' . Carbon::now();
    }
    
    
    public function create(LabelRequest $request) {
        $file = $this->label->store($request->all());
        
        if($request->printer == 'CSV') return $file;
        
        return response()->streamDownload(function() use (&$file) {echo $file;}, $this->fileName, [
            "Content-type" => "application/pdf",
            "Content-Disposition" => "attachment; filename=$this->fileName"
        ]);
    }


    public function getUserLabelConfig(LabelRequest $request){
        $json = $this->label->getUserLabelConfig();
        
        return response()->json($json,200);
    }
}
