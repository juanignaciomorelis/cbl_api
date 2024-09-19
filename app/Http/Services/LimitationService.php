<?php

namespace App\Http\Services;

use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Models\Receipt;
use App\Models\Integration;

class LimitationService extends Service
{
    private $limitationRepository;
    
    public function __construct($userId){
        $this->limitationRepository = new LimitationsMongoRepository($userId);
    }
    
    public function addTotalLimitationsCount($planId){
        
        //Comprobantes
        $receiptsCount = Receipt::count();
        $this->limitationRepository->addTotalLimitations($planId, $receiptsCount, 'invoice');
        
        //Integraciones
        $integrationsCount = Integration::count();
        $this->limitationRepository->addTotalLimitations($planId, $integrationsCount, 'integrations');
        
        return ['count' => [
                            'receipt' => $receiptsCount,
                            'integrations' => $integrationsCount
                           ]
               ];
        
    }
}