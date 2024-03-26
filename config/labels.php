
<?php

return [
    'barcodes' => ['C128', 'EAN8', 'EAN13', 'UPCA'],
    'barcodeOptions' => [
        'C128'  => ['length' => 48], //STRING 48 digit - ASCII
        'EAN8'  => ['length' => 8], //INT 8 digit | Control Number: 0 - Ej: 12345670
        'EAN13' => ['length' => 13], //INT 13 digit | Control Number: 1 - Ej: 1234567891231
        'UPCA'   => ['length' => 12] //INT 12 digit | Control Number: 8 - Ej: 123456789128
    ],
    'printers' => [
        'Etiquetas',
        'A4',
        'CSV',
    ],
    'sizeConfig' => [
        'width'  => [57, 40, 31],
        'height' => [32, 25, 22],
        '57x32' => 5.9,
        '40x25' => 4.5,
        '31x22' => 3,
        'string' => 30,
    ],
];