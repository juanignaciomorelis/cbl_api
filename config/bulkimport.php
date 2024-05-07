<?php
$columns = [
    'Nombre' =>'Nombre',
    'Cod SKU agrupador' =>'Cod SKU agrupador',
    'SKU variante'=>'SKU variante',
    'Tipo'  =>'Tipo',
    'Moneda'=>'Moneda',
    'Rubro' =>'Rubro',
    'Subrubro'=>'Subrubro',
    'descripcion'=>'descripcion',
    'proveedor origen'=>'proveedor origen',
    'cuentas compra'=>'cuentas compra',
    'cuentas venta'=>'cuentas venta',
    'cuenta mercaderia'=>'cuenta mercaderia',
    'alcanzado rg'=>'alcanzado rg',
    'observaciones'=>'observaciones',
    'Nombre de variante'=>'Nombre de variante',
    'Atributo 1'=>'Atributo 1',
    'Variante de atributo 1'=>'Variante de atributo 1',
    'Atributo 2'=>'Atributo 2',
    'Variante de atributo 2'=>'Variante de atributo 2',
    'precio unitario'=>'precio unitario',
    'tipo de iva'=>'tipo de iva',
    'costo interno'=>'costo interno',
    'rentabilidad'=>'rentabilidad',
    'codigo de barra'=>'codigo de barra',
    'stock minimo'=>'stock minimo',
    'cod oem'=>'cod oem',
    'Observaciones de variante'=>'Observaciones de variante',
];

return [
    'concept' => [
        'map' => [
            'Nombre' => 'Nombre',
            'CodigoPadre' => 'Codigo',
            'Descripcion' => 'Descripcion',
            'PrecioUnitario' => 'PrecioUnitario',
            'Observaciones' => 'Observaciones',
            'Iva' => 'Iva',
            'Tipo' => 'Tipo',
            'CostoInterno' => 'CostoInterno',
            'StockMinimo' => 'StockMinimo',
            'CodigoOEM' => 'CodigoOEM',
            'Rentabilidad' => 'Rentabilidad',
            'CodigoBarras' => 'CodigoBarras',
            'Rubro' => 'IDRubro',
            'SubRubro' => 'IDSubRubro',
            'PlanDeCuentaVentas' => 'IDPlanDeCuentaVentas',
            'PlanDeCuentaCompras' => 'IDPlanDeCuentaCompras',
            'PlanDeCuentaMercaderia' => 'IDPlanDeCuentaMercaderia',
            'Moneda' => 'IDMoneda',
            'AplicaRG5329' => 'AplicaRG5329'
        ]
    ],
    'variant' => [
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
        'colums' => count($columns),
        'map' => [
            'parent' => [
                //Datos del Padre
                $columns['Tipo']=> 'type',
                $columns['Nombre']=> 'name',
                $columns['Rubro']=> 'headingId',
                $columns['Subrubro']=> 'subHeadingId',
                $columns['descripcion']=> 'description',
                $columns['Moneda']=> 'currencyId',
                $columns['tipo de iva']=> 'iva',
                $columns['Cod SKU agrupador']=> 'code',
                $columns['proveedor origen']=> 'personId', //revisar
                $columns['cuentas compra']=> 'purchasePlanId',
                $columns['cuentas venta']=> 'salePlanId',
                $columns['cuenta mercaderia']=> 'merchandisePlanId',
                $columns['alcanzado rg']=> 'RG5329',
                $columns['observaciones']=> 'observations',
                
                ///Datos globales
                $columns['codigo de barra'] => 'barcode',
                $columns['cod oem']=> 'oemCode',
            ],
            'children' => [
                //Datos de la variante
                $columns['SKU variante'] => 'code',
                $columns['rentabilidad'] => 'profitability',
                $columns['costo interno'] => 'internalCost',
                $columns['precio unitario'] => 'unitPrice',
                $columns['Observaciones de variante'] => 'observations',
                $columns['stock minimo'] => 'minStock',
                $columns['Nombre de variante'] => 'name',

                ///Datos globales
                $columns['codigo de barra'] => 'barcode',
                $columns['cod oem'] => 'oemCode',

                //Atributos
                $columns['Atributo 1'] => 'attribute1',
                $columns['Variante de atributo 1'] => 'itemAttribute1',
                $columns['Atributo 2'] => 'attribute2',
                $columns['Variante de atributo 2'] => 'itemAttribute2',
            ],
        ]
    ]
];