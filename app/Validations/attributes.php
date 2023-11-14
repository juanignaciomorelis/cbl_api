<?php

use Illuminate\Validation\Rule;

return [
    "params" =>[
        "active" => [Rule::in(['true', 'false'])],
        "paginate" => ['boolean'],   
    ],
    "select" => [],
    "distinct" => [],
    "filter" => [
        'Activo' => 'active',
    ],
    "map" => [
        "IDAtributo"    =>  "id",
        "IDUsuario"     =>  "userId",
        "Nombre"        =>  "name",
        "Descripcion"   =>  "description",
        "Activo"        =>  "active",
    ],
];