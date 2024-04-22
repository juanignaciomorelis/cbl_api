<?php

return [
    'variant' => [
        'colums' => 29,
        'map' => [
            'parent' => [
                //Datos del Padre
                'Tipo' => 'type',
                'Nombre' => 'name',
                'Rubro' => 'headingId',
                'Subrubro' => 'subHeadingId',
                'descripcion' => 'description',
                'Moneda' => 'currencyId',
                'tipo de iva' => 'iva',
                'SKU padre' => 'code',
                'proveedor origen' => 'personId', //revisar
                'cuentas compra' => 'purchasePlanId',
                'cuentas venta' => 'salePlanId',
                'cuenta mercaderia' => 'merchandisePlanId',
                'alcanzado rg' => 'RG5329',
                'observaciones' => 'observations',
                ///Datos globales
                'codigo de barra' => 'barcode',
                'cod oem' => 'oemCode',
            ],
            'children' => [
                //Datos de la variante
                'SKU variante' => 'code',
                'rentabilidad' => 'profitability',
                'costo interno' => 'internalCost',
                'precio unitario' => 'unitPrice',
                'Observaciones de variante' => 'observations',
                'stock minimo' => 'minStock',
                'Nombre de variante' => 'name',
                ///Datos globales
                'codigo de barra' => 'barcode',
                'cod oem' => 'oemCode',
                //Atributos
                'Atributo 1' => 'attribute1',
                'Variante de atributo 1' => 'itemAttribute1',
                'Atributo 2' => 'attribute2',
                'Variante de atributo 2' => 'itemAttribute2',
            ],
        ]
    ]
];