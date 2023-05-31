<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TreasuryController extends Controller
{
    //Controlador de tesoreria
    
    //Mockups
    
    private $result_msj_error = ['code' => 'internal_code_error', 'message' => 'Internal message error.'];
    
    public function financialInstitutions(Request $request) {
        
        //Instituciones POST
                        
        if ($request->http_code == 201) {
          return response()->json(['id' => 123], 201);
        }
        
        if ($request->http_code == 400 ||$request->http_code == 404) {
          return response()->json($this->result_msj_error, $request->http_code);
        }
                        
    }
    
    public function showFinancialInstitutions(Request $request, int $http_code = 200){
        
        //Instituciones GET
        
        if ($http_code == 400 || $http_code == 404) {
            return response()->json($this->result_msj_error, $http_code);
        }
        
        if ($http_code == 403) {
            return response()->json('', $http_code);
        }

        $result_obj = '';
        
        if (isset($request->id)) {
            
            $result_obj = '{
                "id": 1212,
                "baseBankId": 3,
                "currencyId": 29456,
                "accountPlanId": 572478,
                "enabled": true,
                "accountName": "Nombre o numero de cuenta",
                "initialBalance": 100.00,
                "executive": "Nombre Ejecutivo",
                "address": "Scalabrini Ortiz 98",
                "phone": "43031234",
                "email": "gaston.gentile@contabilium.com",
                "observations": "Aceptable",
                "type": "B",
                "actualBalance": 200.00
                }';
            
        } else {
            
            $result_obj = '{
                            "data": [
                                {
                                "id": 1, 
                                "type": "Banco",
                                "financialInstitution": "Banco CETELEM Argentina",
                                "enabled": true,
                                "accountName": "Cuenta de prueba en Banco",
                                "currencySymbol": "$",
                                "currentBalance": 100.00
                                },
                                {
                                "id": 1, 
                                "type": "Banco",
                                "financialInstitution": "DEFAULT",
                                "enabled": false,
                                "accountName": "Cuenta de prueba en Banco",
                                "currencySymbol": "$",
                                "currentBalance": 100.00
                                }
                            ],
                            "meta": {
                                "current_page": 1,
                                "from": 1,
                                "last_page": 7,
                                "links": [
                                    {
                                        "url": null,
                                        "label": "&laquo; Previous",
                                        "active": false
                                    },
                                    {
                                        "url": "http://localhost:8001/api/financialinstitutions?page=1",
                                        "label": "1",
                                        "active": true
                                    },
                                    {
                                        "url": "http://localhost:8001/api/financialinstitutions?page=2",
                                        "label": "2",
                                        "active": false
                                    }
                                ],
                                "path": "http://localhost:8001/api/financialintitutions",
                                "per_page": 15,
                                "to": 15,
                                "total": 100
                            }
                        }';
            
        }
        
        return response()->json(json_decode($result_obj), $http_code);
        
    }
    
    public function updateFinancialInstitutions(Request $request, int $http_code = 200) {
        
        //Instituciones UPDATE
        
        if ($http_code == 400 || $http_code == 404) {
            return response()->json($this->result_msj_error, $http_code);
        }
        
        if ($http_code == 403) {
            return response()->json('', $http_code);
        }
        
        if ($http_code == 200 && isset($request->id) && isset($request->baseBankId)) {
            return response()->json('', 204);
        }
        
        return response()->json($this->result_msj_error, 404);
        
    }
    
    public function destroyFinancialInstitutions(Request $request, int $http_code = 200) {
        
        //Instituciones DELETE
        
        if ($http_code == 400 || $http_code == 404) {
            return response()->json($this->result_msj_error, $http_code);
        }
        
        if ($http_code == 403) {
            return response()->json('', $http_code);
        }
        
        if ($http_code == 200 && isset($request->id)) {
            return response()->json('', 204);
        }
        
        return response()->json($this->result_msj_error, 404);
        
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
