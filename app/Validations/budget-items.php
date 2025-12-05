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
                "Reserva" => "reserve",
            ],
        ],
    ],

    // Configuración para relaciones que deben devolver solo el elemento más reciente
    "most-recent" => [
        "stock" => "FechaModificacion" // relación => campo para ordenar
    ],

    "aditional-map" => []
];
