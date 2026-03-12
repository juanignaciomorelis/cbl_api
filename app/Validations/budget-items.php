<?php

return [
    "map" => [
        "Cantidad" => "total",
        "Concepto" => "description",
        "PrecioUnitario" => "unitPrice",
        "Iva" => "iva",
        "Bonificacion" => "bonus",
        "IDConcepto" => "conceptId",
        "IDMoneda" => "currencyId",
        "IDTasaIva" => "ivaRateId"
    ],

    "relations" => [
        "concept" => [
            "Codigo" => "code",
            "stock" => [
                "Stock" => "stock",
                "StockMinimo" => "minStock",
                "Reserva" => "reserve",
            ],
        ],
    ],

    // Configuration for relations that should return only the most recent item
    // Use the full relation path (e.g.: "concept.stock" not just "stock")
    "most-recent" => [
        "concept.stock" => "FechaModificacion" // relation => field to sort by
    ],

    "aditional-map" => []
];
