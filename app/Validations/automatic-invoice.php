<?php

return [
    "params" => [
        'FAEstadoFacturacion' => ['required', 'string', 'in:N,P,S,A'],
        'FAFechaInicio' => ['nullable', 'string'],
        'FAFechaUltimaOV' => ['nullable', 'string'],
        'FADiasHastaOV' => ['nullable', 'integer'],
        'FAIntegraciones' => ['required', 'array'],
        'FAIntegraciones.*.IDIntegracion' => ['required', 'integer'],
        'FAIntegraciones.*.Nombre' => ['required', 'string'],
        'FAIntegraciones.*.Tipo' => ['required', 'string'],
        'FAIntegraciones.*.FAIntegracionActivo' => ['sometimes', 'boolean'],
    ],
    "map" => [
        "FAEstadoFacturacion" => "estadoFacturacion",
        "FAFechaInicio" => "fechaInicio",
        "FAFechaUltimaOV" => "fechaUltimaOV",
        "FADiasHastaOV" => "diasHastaOV",
        "FAIntegraciones" => "integraciones"
    ]
];
