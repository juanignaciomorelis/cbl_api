<?php
return [
    "params" =>[
        "paginate" => ['boolean'],
        "limit" => ['integer'],
        "net" => ['boolean'],
    ],
    "distinct" => ["id"],
    "map" => [
        "Nombre" => "name",
        "CobranzaAutomatica" => "automaticCollection",
    ],
    "aditional-map" => [],
];