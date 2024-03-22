<?php

return [
    'barcodes' => ['C128', 'EAN8', 'EAN13', 'UPC'],
    'barcodeOptions' => [
        'C128'  => ['length' => 48], //STRING 48 digit - ASCII
        'EAN8'  => ['length' => 8, 'ctr' => 0], //INT 8 digit | Control Number: 0 - Ej: 12345670
        'EAN13' => ['length' => 13, 'ctr' => 1], //INT 13 digit | Control Number: 1 - Ej: 1234567891231
        'UPC'   => ['length' => 12, 'ctr' => 8] //INT 12 digit | Control Number: 8 - Ej: 123456789128
    ],
    'nameChar' => [
        'min' => 30,
        'max' => 40
    ],
    'printers' => ['Etiquetas', 'A4', 'CSV'],
    'labelSize' => [
        'width'  => [57, 40, 31],
        'height' => [32, 25, 22],
        '57x32' => [
            'view' => [
                'etiquetas' => [
                    'name' => 'labels.label_57x32',
                    'width' => '162pt',
                    'height' => '91pt',
                    'fontSize' => '6pt'
                ],
                'a4' => [
                    'name' => 'labels.a4_57x32',
                    'width' => '162pt',
                    'height' => '91pt',
                    'fontSize' => '6pt'
                ], 
                'csv' => [
                    'name' => 'labels.csv_57x32',
                    'width' => '162pt',
                    'height' => '91pt',
                    'fontSize' => '6pt'
                ]
            ],
            'width' => 162, // mm to pt
            'height' => 91,
            'type' => 'portrait'
        ],
        '40x25' => [
            'view' => [
                'etiquetas' => [
                    'name' => 'labels.label_40x25',
                    'width' => '113pt',
                    'height' => '71pt',
                    'fontSize' => '6pt'
                ],
                'a4' => [
                    'name' => 'labels.a4_57x32',
                    'width' => '113pt',
                    'height' => '71pt',
                    'fontSize' => '6pt'
                ], 
                'csv' => [
                    'name' => 'labels.csv_57x32',
                    'width' => '162pt',
                    'height' => '91pt',
                    'fontSize' => '6pt'
                ]
            ],
            'width' => 113, // mm to pt
            'height' => 71,
            'type' => 'portrait'
        ],
        '31x22' => [
            'view' => [
                'etiquetas' => [
                    'name' => 'labels.label_31x22',
                    'width' => '88pt',
                    'height' => '91pt',
                    'fontSize' => '6pt'
                ],
                'a4' => [
                    'name' => 'labels.a4_57x32',
                    'width' => '88pt',
                    'height' => '91pt',
                    'fontSize' => '6pt'
                ], 
                'csv' => [
                    'name' => 'labels.csv_57x32',
                    'width' => '88pt',
                    'height' => '62pt',
                    'fontSize' => '6pt'
                ]
            ],
            'width' => 88, // mm to pt
            'height' => 62,
            'type' => 'portrait'
        ]
    ]
];