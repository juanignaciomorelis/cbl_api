<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RequestAdminLog;

class RequestAdminController extends Controller
{
    

    public function dashboard()
    {   
        $requests = RequestAdminLog::all();
        return view('request_dashboard', compact('requests'));
    }
}
