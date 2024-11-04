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
        "IDComprobante" => "id",
        "IDUsuario" => "user_id",
        "IDPersona" => "person_id",
        "IDMoneda" => "currency_id",
        "IDPuntoVenta" => "sale_point_id",
        "Tipo" => "type",
        "Numero" => "number",
        "FechaComprobante" => "receipt_date",
        "Modo" => "mode",
        "ImporteTotalNeto" => "total_net_amount",
        "ImporteTotalBruto" => "total_gross_amount",
        "FechaCAE" => "cae_date",
        "FechaAlta" => "created_at",
    ],
    "relations" => [
        "person" => [
            "NombreFantansia" => "fantasy_name",
            "RazonSocial" => "social_reason",
            "NroDocumento" => "document_number",
            "TipoDocumento" => "document_type",
            "Telefono" => "phone",
            "CondicionIva" => "vat_condition",
        ],
        "salePoint" => [
            "Punto" => "point"
        ]
    ],
    "cl-uy" => [
        "Serie" => "serie"
    ]
];