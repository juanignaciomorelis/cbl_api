<?php

return [
    "params" => [
        "net" => "boolean",
        "search" => ["string", "nullable"],
        "paginate" => "boolean",
    ],
    "net" => [
        "Activo" => "activo",
        "IDBanco" => "idBanco",
        "currency" => ["currencybase" => ["CodigoMoneda" => "moneda"]],
        "baseBank" => ["Nombre" => "nombreBancoBase"],
        "NroCuenta" => "nroCuenta",
        "SaldoActual" => "saldoActual",
        "Tipo" => "tipo",

    ],

    "map" => [

    ],

    "aditional-map" => [

    ],
    
    "rules" => [

    ],
];