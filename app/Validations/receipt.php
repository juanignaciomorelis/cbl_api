<?php

return [
    "params" =>[
        'condition' => ['string','max:255'],
        'period' => ['integer','between:0,60'],
        "fromDate" => ['date_format:d/m/Y','required_with:toDate'],
        "toDate" => ['date_format:d/m/Y','after_or_equal:fromDate'],
        "paginate" => ['boolean'],
        "limit" => ['integer'],
        "net" => ['boolean'],
    ],
    "map" => [
        "IDComprobante" => "receiptId",
        "IDUsuario" => "userId",
        "IDPersona" => "personId",
        "IDMoneda" => "currencyId",
        "IDPuntoVenta" => "salePointId",
        "IDVendedor" => "sellerId",
        "Tipo" => "type",
        "Numero" => "number",
        "TipoDestinatario" => "recipientType",
        "FechaVencimiento" => "expirationDate",
        "FechaComprobante" => "receiptDate",
        "Modo" => "mode",
        "ImporteTotalNeto" => "totalNetAmount",
        "ImporteTotalBruto" => "totalGrossAmount",
        "TipoDeCambio" => "exchangeRate",
        "Observaciones" => "observations",
        "FechaCAE" => "caeDate",
        "Saldo" => "balance",
        "Atributos" => "attributes",
        "UsuarioAlta" => "createdBy",
        "FechaAlta" => "createdAt",
        "UsuarioModifica" => "updatedBy",
        "FechaModificacion" => "updatedAt",
    ],
    "relations" => [
        "person" => [
            "NombreFantansia" => "fantasyName",
            "RazonSocial" => "socialReason",
            "NroDocumento" => "documentNumber",
            "TipoDocumento" => "documentType",
            "Telefono" => "phone",
            "Tipo" => "type",
            "CondicionIva" => "vatCondition",
            "Email" => "email",
            "EmailsEnvioFc" => "emailsEnvioFc",
            "Domicilio" => "address",
            "country" => [
                "Nombre" => "name",
                "IDPais" => "countryId"
            ],
            "province" => [
                "Nombre" => "name",
                "IDProvincia" => "stateId"
            ],
            "city" => [
                "Nombre" => "name",
                "IDCiudad" => "cityId"
            ]
        ],
        "salePoint" => [
            "Punto" => "point"
        ],
        "saleCondition" => [
            "FormaDePago" => "paymentMethod",
            "CobranzaAutomatica" => "automaticCollection",
            "PorDefecto" => "default",
            "Nombre" => "name",
            "Activa" => "status",
            "FechaAlta" => "createdAt",
            "Tipo" => "type"
        ],
        "inventory" => [
            "IDInventario" => "inventoryId",
            "Nombre" => "name",
        ],
        "additionalUser" => [
            "IDUsuarioAdicional" => "additionalUserId",
            "Email" => "email"
        ],
        "saleOrder" => [
            "IDOrdenVenta" => "id",
            "NroOrden" => "number"
        ],
        "associatedReceipt" => [
            "IDComprobante" => "associatedReceiptId",
            "IDUsuario" => "userId",
            "IDPersona" => "personId",
            "IDMoneda" => "currencyId",
            "IDPuntoVenta" => "salePointId",
            "Tipo" => "type",
            "Numero" => "number",
            "TipoDestinatario" => "recipientType",
            "FechaVencimiento" => "expirationDate",
            "FechaComprobante" => "receiptDate",
            "Modo" => "mode",
            "ImporteTotalNeto" => "totalNetAmount",
            "ImporteTotalBruto" => "totalGrossAmount",
            "TipoDeCambio" => "exchangeRate",
            "Observaciones" => "observations",
            "FechaCAE" => "caeDate",
            "UsuarioAlta" => "createdBy",
            "FechaAlta" => "createdAt",
            "UsuarioModifica" => "updatedBy",
            "FechaModificacion" => "updatedAt",
            "salePoint" => [
                "Punto" => "point"
            ]
        ],
    ],
    "cl-uy" => [
        "Serie" => "serie"
    ]
];