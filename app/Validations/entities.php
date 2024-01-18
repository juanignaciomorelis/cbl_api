<?php
use App\Providers\Addons\Facades\JWTAuth;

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
        'baseBankId'     => ['required', 'integer'],
        'currencyId'     => ['required', 'integer'],
        'accountPlanId'  => (JWTAuth::accountPlan()) ? 'required|integer':'nullable',
        'enabled'        => ['required', 'boolean'],
        'accountName'    => ['required', 'string', 'max:150'],
        'initialBalance' => ['required', 'numeric'],
        'executive'      => ['nullable', 'string', 'max:200'],
        'address'        => ['nullable', 'string', 'max:300'],
        'phone'          => ['nullable', 'string', 'max:20'],
        'email'          => ['nullable', 'email:rfc,dns', 'max:200'],
        'observations'   => ['nullable', 'string', 'max:300'],
        'type'           => ['required', 'max:1', 'in:B,T'],
        'actualBalance'  => ['required', 'numeric']
    ],
];