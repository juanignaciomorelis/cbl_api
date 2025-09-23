<?php
return [
    'grace_days_debit' => env('DAYS_GRACE_DEBIT') ?: 30,
    'grace_days' => env('DAYS_GRACE') ?: 30,
    'perception_iva_rg5329_min' => env('PERCEPTION_RG5329MIN') ?: 3000,
    'net' => [
        'base_uri' => env('NET_BASE_URI') ?: 'https://invoice-rest.contabilium.com', //https://invoice-rest.contabilium.com | http://posoffv1.contabilium.com
        'timeout' => env('NET_TIMEOUT') ?: 10,
    ]
];
