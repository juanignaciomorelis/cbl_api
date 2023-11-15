<?php

return [
    'product' => [],
    'service' => [],
    'combo' => [
        'item' => [
            'min' => 1,
            'max' => 110,
            'quantity_min' => 0.1,
            'quantity_max' => 999999.99,
            'quantity_combo_min' => 2 //Si el combo tiene 1 solo item su quantity debe ser minimo 2
        ]
    ]
];