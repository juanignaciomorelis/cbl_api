<?php
return [
    "params" =>[
        "paginate" => ['boolean'],
        "limit" => ['integer'],
        "net" => ['boolean'],
    ],
    "distinct" => ["id"],
    "map" => [
        "IDCondicionVenta" => "saleConditionId",
        "Nombre" => "name",
    ],
    "aditional-map" => [],
];