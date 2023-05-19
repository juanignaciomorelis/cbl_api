<?php
namespace App\Contracts;


Interface RedisConnection{

    public function getConnection($country = null);
    
}