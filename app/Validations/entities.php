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
         "IDBancoBase" => 'baseBankId',
         "IDMoneda" => 'currencyId',
         "Activo" => 'enabled',
         "NroCuenta" => 'accountName',
         "SaldoInicial" => 'initialBalance',
         "Ejecutivo" => 'executive',
         "Direccion" => 'address',
         "Telefono" => 'phone',
         "Email" => 'email',
         "Observaciones" => 'observations',
         "Tipo" => 'type',
         "SaldoActual" => 'actualBalance',
         "IDPlanDeCuenta" => "accountPlanId"
    ],
    "aditional-map" => [
        "IDBanco" => 'id',
    ],
    
    "rules" => [

    ],
];