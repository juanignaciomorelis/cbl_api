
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
        '57x32' => ['fontSize'=> 8, 'textLength' => 30],
        '40x25' => ['fontSize'=> 6, 'textLength' => 27],
        '31x22' => ['fontSize'=> 4.5, 'textLength' => 25],
    ],
];