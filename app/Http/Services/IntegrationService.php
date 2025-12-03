<?php

namespace App\Http\Services;

use App\Models\Product;
use App\Repositories\Redis\JwtRedis;
use App\Repositories\Mssql\IntegrationRepository;
use Illuminate\Support\Facades\DB;

class IntegrationService extends Service
{

    private int $userId;
    private string $dbCountry;

    public function __construct(int $userId, string $dbCountry) {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function queueNotificationToOPN($productsId, string $movementType, string $integration, int $integrationId, string $publication, bool $includeCombos)
    {
        $redisRepository = new JwtRedis($this->dbCountry);
        $redisKey = str_replace(" ", "_", $movementType);


        if(!empty($publication) && $integrationId > 0) {
            foreach($productsId as $productId) {
                $value = $this->userId . '_' . $productId . '_' . $integrationId . "_" . $publication;
                $redisRepository->addNotificationToQueue($redisKey, $value);
            }
        } else {
            $integrationRepository = new IntegrationRepository($this->userId, $this->dbCountry);

            if($integrationId > 0) {
                $integrations = $integrationRepository->getIntegration($integrationId);
            } else {
                $integrations = $integrationRepository->getIntegrations()->get();
            }

            foreach($integrations as $integration) {
                $addToRedis = false;
                if($integration->Tipo != 'MercadoPago' && $integration->Tipo != 'MercadoLibre' && $integration->Tipo != 'Shopee' && $integration->Tipo != 'TiendaNube') {
                    $integrationParameters = $integration->parameters;
                    foreach($integrationParameters as $integrationParameter) {
                        if($integrationParameter->Clave == 'Url' && $integration->Valor != ''){
                            $addToRedis = true;
                            break;
                        }
                    }
                } else {
                    $addToRedis = true;
                }

                if($addToRedis) {
                    foreach($productsId as $productId) {
                        $productId = $productId->IDConcepto;
                        if($integration->Tipo != 'MercadoLibre' && $integration->Tipo != 'Shopee' && $integration->Tipo != 'TiendaNube') {
                            $value = $integration->Tipo . '_' . $this->userId . '_' . $productId . '_' . $integrationId . '_' . $publication;
                            $redisRepository->addNotificationToQueue($redisKey, $value);

                            if($includeCombos) {
                                $productComboService = new ProductComboService($this->userId, $this->dbCountry);
                                $combos = $productComboService->getComboIdsByProductId($productId);
                                foreach($combos as $combo) {
                                    $value = $integration->Tipo . '_' . $this->userId . '_' . $combo->IDConceptoCombo . '_' . $integration->IDIntegracion . "_" . $publication;
                                    $redisRepository->addNotificationToQueue($redisKey, $value);
                                }
                            }
                        } else {
                            $publications = DB::connection($this->dbCountry)->select(
                                'EXEC ObtenerPublicacionesParaRedis ' . $this->userId . ',' . $integration->IDIntegracion . ',' . $productId . ',' . ($includeCombos ? 1 : 0) . ',' . '\'\''
                            );

                            foreach($publications as $publication) {
                                $value = $integration->Tipo . '_' . $this->userId . '_' . $productId . '_' . $integration->IDIntegracion . "_" . $publication->text;
                                $redisRepository->addNotificationToQueue($redisKey, $value);
                            }
                        }
                    }
                }
            }

        }
    }

    public function getIntegrations(array $queryParams = [])
    {
        $this->defaultLimit($queryParams['limit'] ?? null);
        $integrationRepository = new IntegrationRepository($this->userId, $this->dbCountry);
        $query = $integrationRepository->getIntegrations($queryParams);

        if ($queryParams['paginate'] ?? null){
            return $query->paginate($this->limit);
        }

        return $query->limit($this->limit)->get();
    }

    public function getConfiguration($id)
    {
        $integrationRepository = new IntegrationRepository($this->userId, $this->dbCountry);
        return $integrationRepository->getConfiguration($id)->first();
    }

    public function getIntegrationsConfig(array $queryParams = [])
    {
        $this->defaultLimit($queryParams['limit'] ?? null);
        $integrationRepository = new IntegrationRepository($this->userId, $this->dbCountry);
        $query = $integrationRepository->getConfigurations($queryParams);
        
        return $query;
    }
}
