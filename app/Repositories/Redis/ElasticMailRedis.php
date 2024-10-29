<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\Redis;

class ElasticMailRedis
{
    //Repositorio para manejar el TTL de ElasticMail
    private $userId;
    private $country;
    private $key;
    private $redis;

    public function __construct(int $userId, string $country)
    {
        $this->userId = $userId;
        $this->country = $country;
        $this->key = config('elasticmail.ttl.keyName') . $country . '_' . $userId;
        $this->redis = Redis::connection('ttl');
    }

    /*
     *  // Establecer la clave 'mi_clave' con el valor 'mi_valor'
        Redis::set('mi_clave', 'mi_valor');

        // Asignar un TTL de 24 horas (86400 segundos)
        Redis::expire('mi_clave', 86400);
    */

    public function create($value){
        return $this->redis->setex($this->key, config('elasticmail.ttl.expire'), $value);
    }

    public function exist(){
        return $this->redis->exists($this->key);
    }
    
    public function set($value){
       $this->redis->set($this->key, $value);
    }

    public function get(){
        return $this->redis->get($this->key);
    }
}