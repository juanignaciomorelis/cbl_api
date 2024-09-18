<?php

namespace App\Http\Services;

use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;
use App\Repositories\Mssql\IntegrationRepository;

class LimitationService
{
    private int $planId;
    private int $userId;
    private string $country;

    private $limitationsMongo;

    public function __construct($userId,$planId, $country) {
        $this->userId = $userId;
        $this->planId = $planId;
        $this->country = $country;

        $this->limitationsMongo = new LimitationsMongoRepository($userId);
    }

    public function deleteIntegrationsWhitPublications(){
        $id = $this->deleteIntegrations();
        $this->deletePublications($id);

        return response(null, 200);
    }

    private function deleteIntegrations() {
        $integrations = new IntegrationRepository($this->userId, $this->country);

        $ids = $integrations->getIntegrations()->get();

        if ($ids[1]) {
            unset($ids[0]);
            $integrations->deleteIntegration($ids);
        }

        return $ids[0];
    }

    private function deletePublications($integration) {
        $publications = new IntegrationPubConfigRepository;

        $ids = $publications->getPubByIntegration($integration)->get();

        $i = 0;
        foreach ($ids as $publication) {
            if ($i > 9) $publications->deletePubByIntegration($publication['IDConfiguracionPublicacionIntegracion']);
        }
    }

}