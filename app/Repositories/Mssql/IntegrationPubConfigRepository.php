<?php
namespace App\Repositories\Mssql;

use App\Models\IntegrationPubConfig;

class IntegrationPubConfigRepository extends IntegrationPubConfig{

    public function __construct(){
        parent::__construct();
    }

    public function getIntegration($conceptId){
        return IntegrationPubConfig::where('IDConcepto', $conceptId)->where('Estado', 'A');
    }

    public function updateIntegrationByConcept($conceptId){

        $integration = $this->repository->getIntegration($conceptId)->first();
        if($integration){
            $integration->UsaPrecioContabilium = 0;
            $integration->ActualizaStock = 0;
            $integration->save();
        }

    }

}
