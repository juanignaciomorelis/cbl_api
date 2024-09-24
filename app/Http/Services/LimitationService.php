<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;
use App\Repositories\Mssql\IntegrationRepository;
use App\Models\Receipt;

class LimitationService
{
    private int $userId;
    private string $country;
    private $limitationRepository;

    public function __construct($userId, $country) {
        $this->userId = $userId;
        $this->country = $country;
        $this->limitationRepository = new LimitationsMongoRepository($userId);
    }

    public function deleteIntegrationsWhitPublications(){
        $id = $this->deleteIntegrations();
        if($id) $this->deletePublications($id);

        return response(null, 200);
    }

    private function deleteIntegrations() {
        $integrations = new IntegrationRepository($this->userId, $this->country);
        throw_if(!$integrationIds = $integrations->getIntegrations()->pluck('IDIntegracion')->toArray(), new ContabiliumException('ENTITY_NOT_FOUND'));

        $max = $this->limitationRepository->getSpecificLimitation('integrations')['max'];

        $i = 1;
        $deleteIds = [];
        foreach ($integrationIds as $integration) {
            if ($i > $max){
                unset($integrationIds[($i-1)]);
                $deleteIds[] = $integration;
            }
                
            $i++;
        }

        $integrations->deleteIntegration($deleteIds);

        return $integrationIds ?? 0;
    }

    private function deletePublications($integration) {
        $publications = new IntegrationPubConfigRepository;
        if (!$ids = $publications->getPubByIntegration($integration)->pluck('IDConfiguracionPublicacionIntegracion')->toArray())
            return 200;

        $max = $this->limitationRepository->getSpecificLimitation('publications')['max'];

        $i = 1;
        foreach ($ids as $publication) {
            if ($i > $max) $publications->deletePubByIntegration($publication);
            $i++;
        }
    }

    public function addTotalLimitationsCount($planId){
        //Comprobantes
        $receiptsCount = Receipt::count();
        $this->limitationRepository->addLimitationUsage('invoice', $planId, $receiptsCount, true);

        //TODO: Se pueden agregar mas servicios para sacar el total

        return ['count' => [
                            'receipt' => $receiptsCount
                           ]
               ];
    }
    
    public function changePlanPruebaToFreemium($planId, $data){
        return $this->limitationRepository->changePlanAccessLimitation($planId);
    }
}