<?php

 return [
     'url' => env('ELASTICMAIL_URL'),
     'from' => env('ELASTICMAIL_USER'),
     'key' => env('ELASTICMAIL_KEY'),
     'endpoint' => [
         'sendMail' => 'email/send',
         'uploadFile' => 'file/upload',
         'listFile' => 'file/listall'
         ],
     'expiresAfterDays' => 1, //Tiempo en Dias
     'view' => 'elasticMail.email_template',
     'ttl' => [
         'keyName' => 'ELASTICMAIL_TTL_',
         'expire' => 86400, //Tiempo en segundos (24hs)
         'totalMail' => 100
     ]
    ];