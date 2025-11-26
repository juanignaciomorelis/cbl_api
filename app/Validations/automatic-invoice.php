<?php

return [
    "params" => [
        'FAEstadoFacturacion' => ['required', 'string', 'in:N,P,S,A'],
        'FAFechaInicio' => 'string|max:10',
        'FAFechaUltimaOV' => 'nullable|string|max:10',
        'FADiasHastaOV' => 'nullable|integer|min:1|max:5',
        'FAIntegraciones' => ['required', 'array'],
        'FAIntegraciones.*.IDIntegracion' => 'required|integer',
        'FAIntegraciones.*.Nombre' => 'required|string|max:255',
        'FAIntegraciones.*.Tipo' => 'required|string|max:100',
        'FAIntegraciones.*.FAIntegracionActivo' => 'boolean',
    ],
    "map" => [
        "FAEstadoFacturacion" => "estadoFacturacion",
        "FAFechaInicio" => "fechaInicio",
        "FAFechaUltimaOV" => "fechaUltimaOV",
        "FADiasHastaOV" => "diasHastaOV",
        "FAIntegraciones" => "integraciones"
    ]
];
