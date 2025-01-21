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
        "PorDefecto" => "default",
        "CobranzaAutomatica" => "automaticCollection",
    ],
    "aditional-map" => [],
];