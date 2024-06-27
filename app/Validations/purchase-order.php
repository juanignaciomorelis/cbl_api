<?php

use Illuminate\Validation\Rule;

return [
    "params" =>[
        'supplierId' => ['integer','min:1'],
        'status' => ['string','max:255'],
        'period' => ['integer','between:0,60'],
        "fromDate" => ['date_format:d/m/Y','required_with:toDate'],
        "toDate" => ['date_format:d/m/Y','after_or_equal:fromDate'],
        "number" => ['integer','min:1'],
        "supplier" =>['string','max:255'],
        "paginate" => ['boolean'],
        "limit" => ['integer'],
        "net" => ['boolean'],
    ],
    "map" => [
        "IDOrdenCompra" => "purchaseOrderId",
        "IDUsuario" => "userId",
        "IDProveedor" => "supplierId",
        "IDMoneda" => "currencyId",
        "NroOrden" => "number",
        "Area" => "area",
        "Solicitante" => "applicant",
        "Fecha" => "date",
        "FechaEntrega" => "deliveryDate",
        "Observaciones" => "observations",
        "Total" => "total",
        "Estado" => "status",
        "TotalNeto" => "netAmount",
        "TipoDeCambio" => "exchangeRate",
    ],
    "relations" => [
        "supplier" => [
            "NombreFantansia" => "fantasyName",
            "RazonSocial" => "socialReason",
            "NroDocumento" => "identificacionNumber",
            "TipoDocumento" => "identificacionType",
            "Telefono" => "phone"
        ]
    ],
    "cl-uy" => [

    ]
];