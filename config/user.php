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
    'validation' => [
        'pwdRegex' => "/^(?=.*[A-Z])(?=.*[a-z])(?=.*[!@#$%^&*()\-_=+\[\]{};:',.<>\/?\\|`~ñáéíóúüÑÁÉÍÓÚÜ]).*$/"
    ]
];