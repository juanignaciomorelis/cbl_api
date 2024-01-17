<?php

return [
    "map" => [
        "IDPresupuestoDetalle" => "budgetDetailId",
        "Cantidad" => "total",
        "Concepto" => "description",
        "PrecioUnitario" => "unitPrice",
        "Iva" => "iva",
        "Bonificacion" => "bonus",
        "IDConcepto" => "conceptId",
        "IDMoneda" => "currencyId",
    ],

    "relations" => [
        "concept" => [
            "Codigo" => "code"
        ]
    ],

    "aditional-map" => []
];