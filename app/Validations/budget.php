<?php

use Illuminate\Validation\Rule;

return [
    "params" =>[
        'condition' => ['string','max:255'],
        'period' => ['integer','between:0,60'],
        "fromDate" => ['date_format:d/m/Y','required_with:toDate'],
        "toDate" => ['date_format:d/m/Y','after_or_equal:fromDate'],
        "status" => [Rule::in(['A','E','B','R','F'])],
        "paginate" => ['boolean'],
        "limit" => ['integer'],
        "net" => ['boolean'],
        "dateValidity" => ['date_format:d/m/Y'],
        "userRegister" => ['email'],
        "sellerId" => ['integer'],
        "type" => ['in:detailed']
    ],
    "net" => [
        "Estado" => "Estado",
        "FechaAlta" => "Fecha",
        "FechaValidez" => "FechaValidez",
        "IDPresupuesto" => "ID",
        "Nombre" => "Nombre",
        "Numero" => "Numero",
        "ImporteTotalNeto" => "Total",
        "person" => [
            "RazonSocial" => "RazonSocial",
            "NroDocumento" => "NroDocumento",
            "TipoDocumento" => "TipoDocumento",
            "NombreFantansia" => "NombreFantansia"
        ],
        "currency" => [
            "currencybase" => [
                "CodigoMoneda" => "Moneda"
            ]
        ]
    ],
    "distinct" => ["id"],
    "filter" => [
        "IDPresupuesto" => "budgetId",
        "Numero" => "number",
        "FechaAlta" => "createdAt",
        "IDPersona" => "personaId",
        "Estado" => "status",
        "IDMoneda" => "currencyId",
        "ImporteTotalNeto" => "totalNetAmount",
    ],
    "map" => [
        "IDPersona" => "personId",
        "Estado" => "status",
        "IDCondicionVenta" => "saleConditionId",
        "IDVendedor" => "sellerId",
        "FechaAlta" => "createdAt",
        "FechaValidez" => "dateValidity",
        "Numero" => "number",
        "IDMoneda" => "currencyId",
        "TipoDeCambio" => "exchangeRate",
        "Observaciones" => "observations",
        "UsuarioAlta" => "userRegister",
        "UsuarioModifica" => "userModifies",
        "Tipo" => "type",
        "ImporteTotalNeto" => "totalNetAmount",
        "ImporteTotalBruto" => "grossTotalAmount"
    ],
    "aditional-map" => [
        "IDPresupuesto" => "budgetId",
        "IDUsuario" => "userId",
    ],
    "relations" => [
        "seller" => [
            "Email" => "email",
        ],
        "person" => [
            "RazonSocial" => "socialReason",
            "NroDocumento" => "identificacionNumber",
            "TipoDocumento" => "identificacionType",
            "Domicilio" => "address",
            "EmailsEnvioFc" => "emailsEnvioFc",
            "PorcentajeDescFijo" => "fixedDiscountPercentage",
            "Email" => "email",
            "country" => [
                "Nombre" => "country"
            ],
            "province" => [
                "Nombre" => "province"
            ],
            "city" => [
                "Nombre" => "city"
            ]
        ],
        "saleCondition" => [
            "Nombre" => "name"
        ]
    ]
];