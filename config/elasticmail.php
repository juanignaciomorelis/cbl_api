<?php

 return [
     'url' => 'https://api.elasticemail.com/v2/',
     'from' => 'devqa@contabilium.com',
     'key' => 'E5580718FFCF696F9B619C20681A397BA01B092CCE3E2AC9763462ABBC069D297506ADA22587BA3EF473739AC9E4955D',
     'endpoint' => [
         'sendMail' => 'email/send',
         'uploadFile' => 'file/upload',
         'listFile' => 'file/listall'
         ],
     'expiresAfterDays' => 1,
     'view' => 'elasticMail.email_template'
    ];
