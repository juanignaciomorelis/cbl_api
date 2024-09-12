<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\ZendeskService;

class ZendeskController extends Controller
{
    public function createKey(Request $request)
    {
        $zendeskService = $this->mockZendeskService();

        $zendeskJWT = $zendeskService->getZendeskJwt($request->header('Authorization'));
        
        return response()->json(["jwt" => $zendeskJWT]);
    }

    private function mockZendeskService()
    {
        return new ZendeskService();
    }
}
