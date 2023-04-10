<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TreasuryController extends Controller
{
    //Controlador de tesoreria
    
    //Mockups
    
    public function financialInstitutions(Request $request) {
        
        //Instituciones
                        
        if ($request->http_code == 201) {
          return response()->json(['id' => 123], 201);  
        }
        
        if ($request->http_code == 400 ||$request->http_code == 404) {
          return response()->json(['code' => 'internal_code_error', 'message' => 'Internal message error.'], $request->http_code);
        }
                        
    }
    
    public function currencies(Request $request){
        
        //Monedas
        
        if ($request->http_code == 201) {
            
            $result_obj = array(
                array('id' => 29456, 
                      'name' => '$ - Pesos Argentinos',
                      'symbol' => '$',
                      'default' => true,
                      'lastChangeType' => 1,
                      'enabled' => true),
                array('id' => 29456, 
                      'name' => 'U$S - Dolar Estadounidense',
                      'symbol' => 'U$S',
                      'default' => false,
                      'lastChangeType' => 201.00,
                      'enabled' => true)
            );
            
            return response()->json($result_obj, $request->http_code);

        }
        
        if ($request->http_code == 400 ||$request->http_code == 404) {
          return response()->json(['code' => 'internal_code_error', 'message' => 'Internal message error.'], $request->http_code);
        }
        
    }
    
}