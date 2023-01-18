<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\MessageService;

class MessageController extends Controller
{
    public function BannerMessage(Request $request) {
        $dashboard_service = new MessageService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));
        
        $message = $dashboard_service->BannerMessage($jwt_decode->country);

        return response()->json($message, 200);
    }

    private function mockJwtService()
    {
        return new JwtService();
    }
}
