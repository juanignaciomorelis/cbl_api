<?php

return [
    'taxCategory' => [
        'RI',    // Responsable Inscripto
        'EX',    // Exento
        'MO',    // Monotributista
        'NA',    // IVA No Alcanzado
        'CF',    // Consumidor Final
        'EXT',   // Exterior
        'EMPUY', // Empresa Uruguay
        'PEQUY', // Pequeña empresa Uruguay
        'EMPCL', // Empresa Chile
    ],
    'personality' => ['J', 'F'],
    'documentType' => [
        'ar' => ['DNI', 'CUIT'],
        'cl' => ['RUT', 'PAS', 'CI', 'EXT'],
        'uy' => ['RUT', 'PAS', 'CI', 'DNI', 'NIFE'],
        'py' => ['RUT', 'PAS', 'CI', 'DNI', 'NIFE'],
    ],
    'validation' => [
        'pwdRegex' => "/^(?=.*[A-Z])(?=.*[a-z])(?=.*[!@#$%^&*()\-_=+\[\]{};:',.<>\/?\\|`~ñáéíóúüÑÁÉÍÓÚÜ]).*$/"
    ]
];