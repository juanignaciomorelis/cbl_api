<?php
namespace App\Http\Controllers;

use Exception;

class HealthCheckController extends Controller
{
    public function __invoke()
    {
        return response()->json(['status' => 'OK'], 200);
    }
}