<?php

use Illuminate\Validation\Rule;

return [
    "params" =>[
        'integrationType' => ['string','max:255'],
        "paginate" => ['boolean'],
        "limit" => ['integer'],
        "net" => ['boolean'],
    ],
    "distinct" => ["id"],
    "map" => [
        "IDIntegracion" => "integrationId",
    ],
    "aditional-map" => [
    ],
];