<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;
use App\Repositories\Mssql\IntegrationRepository;

use function PHPUnit\Framework\returnSelf;

class LimitationService
{
    private int $userId;
    private string $country;

    private $limitationsMongo;

    public function __construct($userId, $country) {
        $this->userId = $userId;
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
        throw_if(!$ids = $integrations->getIntegrations()->pluck('IDIntegracion')->toArray(), new ContabiliumException('ENTITY_NOT_FOUND'));

        $id = $ids[0];
        if (isset($ids[1])) {
            unset($ids[0]);
            $integrations->deleteIntegration($ids);
        }

        return $id;
    }

    private function deletePublications($integration) {
        $publications = new IntegrationPubConfigRepository;
        if (!$ids = $publications->getPubByIntegration($integration)->pluck('IDConfiguracionPublicacionIntegracion')->toArray())
            return 200;

        $i = 0;
        foreach ($ids as $publication) {
            if ($i > 9) $publications->deletePubByIntegration($publication);
            $i++;
        }
    }

}