<?php
$concept = [
    'Nombre' => 'Nombre',
    'Url Imagen' => 'Foto',
    'Estado' => 'Estado',
    'SKU' => 'Codigo',
    'Tipo' => 'Tipo',
    'Moneda' => 'Moneda',
    'Rubro' => 'Rubro',
    'Subrubro' => 'Subrubro',
    'descripción' => 'Descripcion',
    'proveedor origen' => 'CodigoProveedor',
    'cuentas compra' => 'PlanDeCuentaCompras',
    'cuentas venta' => 'PlanDeCuentaVentas',
    'cuenta mercaderia' => 'PlanDeCuentaMercaderia',
    'RG 5329-2023' => 'AplicaRG5329',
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
        'ar' => ['ARS', 'USD'],
        'cl' => ['ARS','USD','UYU','CLP','EUR'],
        'uy' => ['ARS','USD','UYU']
    ],
    'conection' => [
        'ar' => [
            env('DB_CONNECTION', 'sqlsrv').":server=".env('DB_HOST').";database=".env('DB_DATABASE'),
            env('DB_USERNAME'),
            env('DB_PASSWORD'),
        ],
        'cl' => [
            env('DB_CONNECTION', 'sqlsrv').":server=".env('DB_HOST_CL').";database=".env('DB_DATABASE_CL'),
            env('DB_USERNAME_CL'),
            env('DB_PASSWORD_CL'),
        ],
        'uy' =>[ 
            env('DB_CONNECTION', 'sqlsrv').":server=".env('DB_HOST_UY').";database=".env('DB_DATABASE_UY'),
            env('DB_USERNAME_UY'),
            env('DB_PASSWORD_UY'),
        ]
    ],
    'concept' => [
        'max' => 1000,
        'columns' => count($concept),
        'map' => $concept
    ],
];