<?php
namespace App\Repositories\Mssql;

use App\Models\IntegrationPubConfig;

class IntegrationPubConfigRepository{

    public function getIntegration($conceptId){
        return IntegrationPubConfig::where('IDConcepto', $conceptId)->where('Estado', 'A');
    }

    public function updateIntegrationByConcept($conceptId){

        $integration = $this->getIntegration($conceptId)->first();

        if($integration){
            $integration->UsaPrecioContabilium = 0;
            $integration->ActualizaStock = 0;

            $integration->save();
        }

    }

    public function getPubByIntegration($integrationId){
        if (!is_array($integrationId)) $integrationId = [$integrationId];
        return IntegrationPubConfig::whereIn('IDIntegracion', $integrationId)->orderBy('IDConfiguracionPublicacionIntegracion');
    }

    public function deletePubByIntegration($publicationId){
        return IntegrationPubConfig::where('IDConfiguracionPublicacionIntegracion', $publicationId)->delete();
    }

}
