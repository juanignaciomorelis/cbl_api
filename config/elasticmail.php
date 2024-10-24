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
     'expiresAfterDays' => 1,
     'view' => 'elasticMail.email_template'
    ];
