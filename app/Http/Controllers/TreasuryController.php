<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TreasuryController extends Controller
{
    //Controlador de tesoreria
    
    //Mockups
    
    public function financialInstitutions(Request $request) {
                        
        if ($request->http_code == 201) {
          return response()->json(['id' => 123], 201);  
        }
        
        if ($request->http_code == 400 ||$request->http_code == 404) {
          return response()->json(['code' => 'internal_code_error', 'message' => 'Internal message error.'], $request->http_code);
        }
                        
    }

}