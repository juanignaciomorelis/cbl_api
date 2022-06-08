<?php

namespace App\Http\Services;

use App\Repositories\Redis\CodeValidationRedis;
use Illuminate\Support\Facades\Redis;
use App\Models\RequestAdminLog;
use \SendGrid\Mail\Mail;
use Illuminate\Http\Request;


class RequestLogService 
{

    private $controller;

    public function __construct(string $controller)
    {
        $this->controller = $controller;
    }

	public function log(string $endpoint, Request $request)
    {
        RequestAdminLog::create([
            "endpoint"   => $endpoint,
            "controller" => $this->controller,
            "request"    => str_replace(' ', '', $request->getContent()),
        ]);
    }
}

?>