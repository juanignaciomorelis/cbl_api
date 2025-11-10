<?php

return [
    'product' => [],
    'service' => [],
    'imageType' => ['.jpg', '.jpeg', '.png', '.gif','.JPG', '.JPEG', '.PNG', '.GIF'],
    'combo' => [
        'item' => [
            'min' => 1,
            'max' => 110,
            'quantity_min' => 0.001,
            'quantity_max' => 999999.99,
            'quantity_combo_min' => 2 //Si el combo tiene 1 solo item su quantity debe ser minimo 2
        ]
    ],
    'variant' => [
        'attribute_max' => 2,
        'attribute_item_max' => 10,
        'delete_chunk' => 10,
        'map' => [
            'name' => 'Nombre',
            'code' => 'Codigo',
            'description' => 'Descripcion',
            'status' => 'Estado',
            'currencyId' => 'IDMoneda',
            'unitPrice' => 'PrecioUnitario',
            'iva' => 'Iva',
            'observations' => 'Observaciones',
            'internalCost' => 'CostoInterno',
            'minStock' => 'StockMinimo',
            'oemCode' => 'CodigoOEM',
            'personId' => 'IDPersona',
            'profitability' => 'Rentabilidad',
            'barcode' => 'CodigoBarras',
            'headingId' => 'IDRubro',
            'subHeadingId' => 'IDSubRubro',
            'purchasePlanId' => 'IDPlanDeCuentaCompras',
            'salePlanId' => 'IDPlanDeCuentaVentas',
            'merchandisePlanId' => 'IDPlanDeCuentaMercaderia',
            'visible' => 'Visible',
            'showDetailed' => 'MostrarDetallado',
            'withDispatched' => 'ConDespacho',
            'RG5329' => 'AplicaRG5329',
            'stock' => 'stock',
            'type' => 'Tipo',
            'step' => 'step',
            'attribute' => 'Atributo',
            'variant' => 'Variante',
            'childrenAttributes' => 'ChildrenAttributes',
            'image' => 'Foto',
            'autoPrice' => 'PrecioAutomatico',
            'finalPrice' => 'PrecioFinal',
            'parentConceptId' => 'IDConceptoPadre',
            'providerCode' => 'CodigoProveedor',
            'userId' => 'IDUsuario',
            'id' => 'Id',
            'unitPriceForAll' => 'unitPriceForAll',
            'ivaForAll' => 'ivaForAll',
            'edit' => 'Edit', //Parametro para que el PUT pueda diferenciar variante nueva
            'inUse' => 'inUse',
            "image" => "Foto",
            "ivaRateId" => "IDTasaIva"
        ],
        'step' => [
            'redis' => [
                'key' => 'concept'
            ],
            'limit' => 10,
            'codeAutoincrement' => '-0001',
            'productType' => 'V',
            'serviceType' => 'G'
        ]
    ]
];