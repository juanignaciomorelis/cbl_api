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
        "IDPuntoVenta" => "salePointId",
        "Punto" => "point",
        "FechaAlta" => "createdAt",
        "FechaBaja" => "dischargeDate",
        "PorDefecto" => "default",
        "PorDefectoIntegraciones" => "integrationsDefault",
        "Domicilio" => "address",
        "Alias" => "alias",
        "FechaModificacion" => "updateDate",
        "IDAlicuotasPDV" => "alicuotasPDVId"
    ],
    "aditional-map" => [
    ],
];