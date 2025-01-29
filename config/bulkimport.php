<?php
$concept = [
    'nombre' => 'Nombre',
    'url imagen' => 'Foto',
    'estado' => 'Estado',
    'sku' => 'Codigo',
    'tipo' => 'Tipo',
    'moneda' => 'Moneda',
    'rubro' => 'Rubro',
    'subrubro' => 'SubRubro',
    'descripción' => 'Descripcion',
    'proveedor origen' => 'CodigoProveedor',
    'cuentas compra' => 'PlanDeCuentaCompras',
    'cuentas venta' => 'PlanDeCuentaVentas',
    'cuenta mercaderia' => 'PlanDeCuentaMercaderia',
    'rg 5329-2023' => 'AplicaRG5329',
    'observaciones' => 'Observaciones',
    'tipo de iva' => 'IvaDetalle',
    'tasa iva' => 'Iva',
    'costo interno' => 'CostoInterno',
    'rentabilidad' => 'Rentabilidad',
    'precio unitario' => 'PrecioUnitario',
    'codigo de barra' => 'CodigoBarras',
    'stock minimo' => 'StockMinimo',
    'cod oem' => 'CodigoOEM'
];

return [
    'limit' => 5,
    'currency' => [
        'ar' => ['ARS', 'USD', '$', 'U$S'],
        'cl' => ['USD', 'U$S','CLP','EUR'],
        'uy' => ['USD', 'U$S','UYU']
    ],
    'concept' => [
        'max' => 1000,
        'columns' => count($concept),
        'map' => $concept,
        'mapEng' => [
            "IDUsuario" => "userId",
            "Nombre" => "name",
            "Codigo" => "code",
            "Tipo" => "type",
            "Descripcion" => "description",
            "Estado" => "status",
            "Moneda" => "currency",
            "PrecioUnitario" => "unitPrice",
            "IvaDetalle" => "ivaDetail",
            "Iva" => "iva",
            "Observaciones" => "observations",
            "CostoInterno" => "internalCost",
            "StockMinimo" => "minStock",
            "CodigoOEM" => "oemCode",
            "Rentabilidad" => "profitability",
            "CodigoBarras" => "Barcode",
            "Rubro" => "heading",
            "SubRubro" => "subHeading",
            "PlanDeCuentaCompras" => "purchasePlan",
            "PlanDeCuentaVentas" => "salePlan",
            "PlanDeCuentaMercaderia" => "merchandisePlan",
            "Foto" => "image",
            "CodigoProveedor" => "providerCode",
            "AplicaRG5329" => "RG5329",
        ]
    ],
    'type' => ['P', 'PRODUCTO', 'S', 'SERVICIO'],
    'status' => ['A', 'ACTIVO', 'I', 'INACTIVO'],
    'leng' => [
        "Nombre" => 500,
        "Codigo" => 50,
        "Descripcion" => 500,
        "PrecioUnitario" => 9,
        "Observaciones" => 500,
        "CostoInterno" => 9,
        "StockMinimo" => 4,
        "CodigoOEM" => 50,
        "Rentabilidad" => 6,
        "CodigoBarras" => 128,
        "Rubro" => 128,
        "SubRubro" => 128,
        "PlanDeCuentaCompras" => 150,
        "PlanDeCuentaVentas" => 150,
        "PlanDeCuentaMercaderia" => 150,
        "Foto" => 150,
        "CodigoProveedor" => 150,
        "IvaDetalle" => 30
    ],
    'maxSize' => 1000000, // bytes
    'massiveProcess' => [
        'name' => 'ActualizarMasivamenteProductosYServicios',
        'table' => 'LogProcesosMasivos'
    ],
    'ttl' => 172800
];