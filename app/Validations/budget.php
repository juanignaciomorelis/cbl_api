<?php

use Illuminate\Validation\Rule;

return [
    "params" =>[
        'condition' => ['string','max:255'],
        'period' => ['integer','between:0,60'],
        "fromDate" => ['date_format:d/m/Y'],
        "toDate" => ['date_format:d/m/Y','after_or_equal:fromDate'],
        "status" => [Rule::in(['A','E','B','R','F'])],
        "paginate" => ['boolean'],
        "limit" => ['integer'],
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
            "TipoDocumento" => "TipoDocumento"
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
        "Numero" => "number",
        "Nombre" => "name",
        "Descripcion" => "description",
        "FechaAlta" => "createdAt",
        "FechaValidez" => "dateValidity",
        "FormaDePago" => "wayToPay",
        "Estado" => "status",
        "Observaciones" => "observations",
        "ImporteTotalNeto" => "totalNetAmount",
        "ImporteTotalBruto" => "grossTotalAmount",
        "UsuarioAlta" => "userRegister",
        "UsuarioModifica" => "userModifies",
        "Tipo" => "type",
        "IDCondicionVenta" => "saleConditionId",
        "IDMoneda" => "currencyId",
        "TipoDeCambio" => "exchangeRate",
        "IdVendedor" => "sellerId",
    ],
    "aditional-map" => [
        "IDPresupuesto" => "budgetId",
        "IDUsuario" => "userId",
    ],
    "relations" => [
        "seller" => [
            "Email" => "email",
            "IDUsuarioAdicional" => "additionalUserId",
        ],
        "person" => [
            "IDPersona" => "personId",
            "RazonSocial" => "socialReason",
            "NroDocumento" => "identificacionNumber",
            "TipoDocumento" => "identificacionType",
            "Domicilio" => "address",
            "EmailsEnvioFc" => "emailsEnvioFc",
            "Email" => "email",
            "country" => [
                "IDPais" => "countryId",
                "Nombre" => "country"
            ],
            "province" => [
                "IDProvincia" => "provinceId",
                "Nombre" => "province"
            ],
            "city" => [
                "IDCiudad" => "cityId",
                "Nombre" => "city"
            ]
        ],
        "currency" => [
            "IDMoneda" => "currencyId",
            "currencybase" => [
                "CodigoMoneda" => "currencyCode",
                "Descripcion" => "description"
            ]
        ],
        "saleCondition" => [
            "IDCondicionVenta" => "saleConditionId",
            "Nombre" => "name"
        ]
    ]
];