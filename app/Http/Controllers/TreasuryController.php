<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TreasuryController extends Controller
{
    //Controlador de tesoreria
    
    //Mockups
    
    private $result_msj_error = ['code' => 'internal_code_error', 'message' => 'Internal message error.'];
    
    public function financialInstitutions(Request $request) {
        
        //Instituciones
                        
        if ($request->http_code == 201) {
          return response()->json(['id' => 123], 201);  
        }
        
        if ($request->http_code == 400 ||$request->http_code == 404) {
          return response()->json($this->result_msj_error, $request->http_code);
        }
                        
    }
    
    public function currencies(int $http_code = 200){
        
        //Monedas
                
        if ($http_code == 400 ||$http_code == 404) {
          return response()->json($this->result_msj_error, $http_code);
        }
        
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
            
        return response()->json($result_obj, $http_code);
        
    }
    
    public function banks(int $http_code = 200) {
        
        //Bancos
        
        if ($http_code == 400 ||$http_code == 404) {
          return response()->json($this->result_msj_error, $http_code);
        }
        
        $result_obj = array(
                array('id' => 1,
                      'name' => 'Banco Santander Río S.A.'),
                array('id' => 2,
                      'name' => 'Banco Santander Río S.A.')
            );
            
        return response()->json($result_obj, $http_code);
        
    }
    
    public function accountsPlan(int $http_code = 200) {
        
        //Cuentas
        
        if ($http_code == 400 ||$http_code == 404) {
          return response()->json($this->result_msj_error, $http_code);
        }
        
        $result_obj = array(
                array('id' => 1,
                      'name' => '1.1.1.1 Caja en Pesos'),
                array('id' => 2,
                      'name' => '1.1.1.2 Tarjeta')
            );
            
        return response()->json($result_obj, $http_code);
        
    }
 
}