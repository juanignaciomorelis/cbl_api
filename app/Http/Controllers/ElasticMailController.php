<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\ElasticMailService;
use App\Http\Requests\ElasticMailRequest;

class ElasticMailController extends Controller
{
    public function __construct(public ElasticMailService $elasticMailService)
    {
    }

    public function sendMail(ElasticMailRequest $request)
    {
        $headers = $request->all();
        $headers['iduser'] = JWTAuth::id();

        return $this->elasticMailService->sendMail($headers);
    }
    
    public function listFilesMail()
    {
        return $this->elasticMailService->listFiles();
    }
}
