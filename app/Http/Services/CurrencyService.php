<?php

namespace App\Http\Services;

use App\Repositories\Mssql\CurrencyRepository;
use Illuminate\Support\Facades\Redis;
use App\Exceptions\ContabiliumException;

class CurrencyService{
    
    const BICURRENCY_KEY = 'cbl_bicurrency_service';

    public function __construct(public CurrencyRepository $repository){}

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
        
        $redis = Redis::connection('currencyService');

        $elements = $redis->lRange(self::BICURRENCY_KEY, 0, -1);

        if ($elements) {
            //Verifica si el usuario tiene una activacion en marcha
            $existActivation = array_filter($elements, function ($item) use ($userId) {
                $decodedItem = json_decode($item, true);
                return $decodedItem['userid'] === $userId;
            });

            if ($existActivation) {
                return throw new ContabiliumException("BICURRENCY_PENDING_ACTIVATION");
            } else {
                //No hay ninguna activacion para el usuario
                return $this->createBicurrencyKey($redis, $userId, $country, $email);
            }
        } else {
            //No existe ninguna key para activacion, la creo
            return $this->createBicurrencyKey($redis, $userId, $country, $email);
        }
    }

    private function checkBicurrencyActive()
    {
        //chequea que la bimoneda este inactiva
        $currencies = $this->getCurrencies();

        $bicurrency = array_filter($currencies, function ($elemento) {
            return $elemento['default'] === false;
        });

        if (!empty($bicurrency) && isset($bicurrency[0]['enabled']) && $bicurrency[0]['enabled'])
            return throw new ContabiliumException("BICURRENCY_PREVIOUSLY_ACTIVE");
    }
    
    private function createBicurrencyKey($redis, $userId, $country, $email)
    {
        return $redis->rpush(self::BICURRENCY_KEY, json_encode(
                [
                    'userid' => $userId,
                    'country' => $country,
                    'email' => $email
                ]
        ));
    }

}