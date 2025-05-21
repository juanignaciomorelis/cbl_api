<?php
return [
    'ivaCondition' => [
        'RI' => 'Responsable Inscripto',
        'NI' => 'Responsable NO inscripto',
        'MO' => 'Monotributo',
        'EX' => 'Exento',
        'NA' => 'IVA No Alcanzado',
        'CF' => 'Consumidor Final',
        'EXT' => 'Exterior',
        'EMPCL' => 'Empresa', // Empresa cl
        'EMPUY' => 'Empresa', // Empresa uy
        'PEQUY' => 'Pequeña empresa', // UY
    ],
    'budget' => [
        'itemsHeight' => 485,
        'personalizedItemsHeight' => 480,
        //Colores Exadecimales para el style html
        'template' => [
            'default' => '#EBF2F9',
            'amarillo' => '#FFFF99',
            'celeste' => '#B9EDFF',
            'blanco' => '#FFF', //Blanco c/gris
            'rojo' => '#FF4B21',
            'verde' => '#B6DF89',
            'minimal' => '#FFF', //Blanco 100%
        ],
        'conceptWidth' => 60,
        'descriptionWidth' => 188,
        'tableWidth' => [
            'personalized' => [
                'quantityWidth' => 58,
                'codeWidth' => 61,
                'descriptionWidth' => 210,
                'unitPriceWidth' => 82,
                'ivaWidth' => 43,
                'bonusWidth' => 36,
                'totalWidth' => 67,
            ],
            'default' => [
                'quantityWidth' => 70,
                'codeWidth' => 60,
                'descriptionWidth' => 188,
                'unitPriceWidth' => 94,
                'ivaWidth' => 40,
                'bonusWidth' => 35,
                'totalWidth' => 65,
            ]
        ]
    ],
];
