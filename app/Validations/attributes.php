<?php

use Illuminate\Validation\Rule;

return [
    "params" =>[
        "active" => ['boolean'],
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