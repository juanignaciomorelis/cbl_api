<?php

namespace App\Http\Services;

//use TCPDF;

use App\Exceptions\ContabiliumException;
Use App\Repositories\Mssql\LabelRepository;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Providers\Addons\Facades\JWTAuth;

class LabelService extends Service
{
    function __construct(public LabelRepository $label){
    }

    public function store($payload){
        $this->labelConfig($payload);

        return $this->label->makePDF($payload);
    }

    private function labelConfig($payload) : void 
    {
        $userConfig = new ConfiguracionUsuarioRepository(JWTAuth::id(),JWTAuth::country());

        $key    = array_key_first($payload['dataField']);
        $fields = array_keys($payload['dataField'][$key]);
        
        unset($key);

        $fields = array_diff($fields, ['currencySymbol']);        

        $json = [
            "printer" => $payload['printer'],
            "barcodeFormat" => $payload['barcodeFormat'],
            "labelSize" => $payload['labelSize']['width'].'x'.$payload['labelSize']['height'],
            "labelQuantity" => $payload['labelQuantity'],
            "dataField" => $fields,
        ];

        if (!$userConfig->getUserLabelConfig()) $userConfig->saveLabelConfig(json_encode($json));
        if ($userConfig->getUserLabelConfig()) $userConfig->updateLabelConfig(json_encode($json));
    }


    public function getUserLabelConfig(){
        $userConfig = new ConfiguracionUsuarioRepository(JWTAuth::id(),JWTAuth::country());
        if (!$userConfig->getUserLabelConfig()) throw new ContabiliumException('ENTITY_NOT_FOUND');

        return json_decode($userConfig->getUserLabelConfig()->Valor);
    }

}