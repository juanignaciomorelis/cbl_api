<?php
$concept = [
    'nombre' => 'Nombre',
    'url imagen' => 'Foto',
    'estado' => 'Estado',
    'sku' => 'Codigo',
    'tipo' => 'Tipo',
    'moneda' => 'Moneda',
    'rubro' => 'Rubro',
    'subrubro' => 'Subrubro',
    'descripción' => 'Descripcion',
    'proveedor origen' => 'CodigoProveedor',
    'cuentas compra' => 'PlanDeCuentaCompras',
    'cuentas venta' => 'PlanDeCuentaVentas',
    'cuenta mercaderia' => 'PlanDeCuentaMercaderia',
    'rg 5329-2023' => 'AplicaRG5329',
    'observaciones' => 'Observaciones',
    'tipo de iva' => 'Iva',
    'costo interno' => 'CostoInterno',
    'rentabilidad' => 'Rentabilidad',
    'precio unitario' => 'PrecioUnitario',
    'codigo de barra' => 'CodigoBarras',
    'stock minimo' => 'StockMinimo',
    'cod oem' => 'CodigoOEM',
];

return [
    'limit' => 5,
    'currency' => [
        'ar' => ['ARS', 'USD', '$', 'U$S'],
        'cl' => ['ARS','USD', '$', 'U$S','UYU','CLP','EUR'],
        'uy' => ['ARS','USD', '$', 'U$S','UYU']
    ],
    'concept' => [
        'max' => 1000,
        'columns' => count($concept),
        'map' => $concept
    ],
    'type' => ['P', 'PRODUCTO', 'S', 'SERVICIO'],
    'status' => ['A', 'ACTIVO', 'I', 'INACTIVO'],
    'massiveProcess' => [
        'name' => 'ActualizarMasivamenteProductosYServicios',
        'table' => 'LogProcesosMasivos'
    ]
];