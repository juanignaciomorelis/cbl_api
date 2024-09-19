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
        $this->limitationRepository->addLimitationUsage('invoice', $planId, $receiptsCount, true);
        
        //TODO: Se pueden agregar mas servicios para sacar el total

        return ['count' => [
                            'receipt' => $receiptsCount
                           ]
               ];
        
    }
}