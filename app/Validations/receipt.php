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
        "Tipo" => "type",
        "Numero" => "number",
        "FechaComprobante" => "receiptDate",
        "Modo" => "mode",
        "ImporteTotalNeto" => "importeTotalNeto",
        "ImporteTotalBruto" => "importeTotalBruto",
        "FechaCAE" => "CAEdate",
        "FechaAlta" => "createdAt",
    ],
    "relations" => [
        "person" => [
            "NombreFantansia" => "fantasyName",
            "RazonSocial" => "socialReason",
            "NroDocumento" => "identificacionNumber",
            "TipoDocumento" => "identificacionType",
            "Telefono" => "phone",
            "CondicionIVA" => "vatCondition",
        ],
        "salePoint" => [
            "Punto" => "point"
        ]
    ],
    "cl-uy" => [
        "Serie" => "serie"
    ]
];