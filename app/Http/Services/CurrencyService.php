<?php

namespace App\Http\Services;

use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Redis\BicurrencyRedis;
use App\Exceptions\ContabiliumException;

class CurrencyService{
    
    public function __construct(
            public CurrencyRepository $repository,
            public BicurrencyRedis $bicurrencyRepository
    ){}

    public function getCurrencies()
    {
        $query = $this->repository->getCurrencies();

        $result = [];
        
        foreach ($query as $value) {
            
            $result[] = ['id' => (int)$value->IDMoneda,
                         'name' => $value->CodigoMoneda . ' - ' . $value->Descripcion,
                         'symbol' => $value->CodigoMoneda,
                         'default' => (bool)$value->PorDefecto,
                         'lastChangeType' => (double)$this->repository->lastChangeType($value->IDMoneda),
                         'enabled' => (bool)$value->Activa];
        }
        
        return $result;
    }

    public function activeBicurrency($userId, $country, $email)
    {
        $this->checkBicurrencyActive();

        //$activations = $this->bicurrencyRepository->lrange();
        $activations = $this->bicurrencyRepository->smembers();

        if ($activations) {
            //Verifica si el usuario tiene una activacion en marcha
            $existActivation = $this->existActivation($activations, $userId);

            if ($existActivation) {
                throw new ContabiliumException("BICURRENCY_PENDING_ACTIVATION");
            } else {
                //No hay ninguna activacion para el usuario
                return $this->bicurrencyRepository->sadd($userId, $country, $email);
            }
        } else {
            //No existe ninguna key para activacion, la creo
            return $this->bicurrencyRepository->sadd($userId, $country, $email);
        }
    }
    
    public function statusBicurrency($userId)
    {
        $activations = $this->bicurrencyRepository->smembers();

        $existActivation = $this->existActivation($activations, $userId);
        
        return $existActivation ? throw new ContabiliumException("BICURRENCY_PENDING_ACTIVATION")
                                : response()->noContent();
    }

    private function checkBicurrencyActive()
    {
        //chequea que la bimoneda este inactiva
        $currencies = $this->getCurrencies();

        $bicurrency = array_filter($currencies, function ($elemento) {
            return $elemento['default'] === false;
        });

        if (!empty($bicurrency)) {
            $firstBicurrency = reset($bicurrency);
            if ($firstBicurrency['enabled']) {
                throw new ContabiliumException("BICURRENCY_PREVIOUSLY_ACTIVE");
            }
        }
    }
    
    private function existActivation($activations, $userId)
    {
        $existActivation = array_filter($activations, function ($item) use ($userId) {
            $decodedItem = json_decode($item, true);
            return $decodedItem['userid'] === $userId;
        });

        return $existActivation;
    }

}