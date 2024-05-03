<?php

use Illuminate\Validation\Rule;

return [
    "params" =>[
        "name" => ['string','max:255'],
        "paginate" => ['boolean'],
        "limit" => ['integer'],
        "net" => ['boolean'],
    ],
    "map" => [
        "IDListaPrecio" => "priceListId",
        "IDUsuario" => "userId",
        "Nombre" => "name",
        "Observaciones" => "observations",
        "Activa" => "active",
        "FechaAlta" => "createdAt",
        "FechaModificacion" => "updatedAt ",
        "Porcentaje" => "percentage",
        "AutoLista" => "autolist",
    ],
    "relations" => [
    ],
];