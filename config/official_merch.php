<?php

// Original collection and USD prices approved by Reny on December 2, 2026.
// Yoycol blank products and their published sizes approved December 4, 2026.
// Base codes are not custom template or fulfillment SKU IDs.
// Supplier checkout uses explicit YoycolProduct.official_code assignments.
// Manual PayPal checkout uses the approved codes and sizes directly.
return [
    // Reference measurements by size [chest circumference, length] in cm, December 12, 2026.
    'yoycol_bases' => [
        '3MTXZB23' => [
            'sizes' => ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL'],
            'tolerance_cm' => 5,
            'measurements' => [
                'S' => [91.5, 74],
                'M' => [99, 76],
                'L' => [111.8, 79],
                'XL' => [119, 81],
                '2XL' => [127, 84],
                '3XL' => [134.6, 86],
                '4XL' => [142, 88],
                '5XL' => [150, 90],
            ],
        ],
        '3MHZDM16' => [
            'sizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL'],
            'tolerance_cm' => 5,
            'measurements' => [
                'XS' => [96, 66],
                'S' => [104, 69],
                'M' => [112, 71],
                'L' => [120, 74],
                'XL' => [130, 76],
                '2XL' => [140, 79],
                '3XL' => [150, 81],
                '4XL' => [160, 84],
                '5XL' => [170, 86],
                '6XL' => [180, 89],
            ],
        ],
        '3MJKJM03' => [
            'sizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL'],
            'note' => 'Forro interior naranja',
            'tolerance_cm' => 3,
            'measurements' => [
                'XS' => [112, 69],
                'S' => [120, 70],
                'M' => [128, 71],
                'L' => [136, 72],
                'XL' => [143, 74],
                '2XL' => [150, 76],
                '3XL' => [158, 78],
                '4XL' => [165, 79],
                '5XL' => [170, 80],
            ],
        ],
        '3AMSYS15' => ['sizes' => ['M']],
    ],
    'products' => [
        ['code' => 'V3-T07', 'name' => 'Camiseta Marfil vivo', 'image' => 'camiseta-marfil-vivo', 'price' => 40, 'yoycol_base_code' => '3MTXZB23'],
        ['code' => 'V3-T02', 'name' => 'Camiseta Dragón sombra', 'image' => 'camiseta-dragon-sombra', 'price' => 40, 'yoycol_base_code' => '3MTXZB23'],
        ['code' => 'T02', 'name' => 'Camiseta Luna roja', 'image' => 'camiseta-luna-roja', 'price' => 40, 'yoycol_base_code' => '3MTXZB23'],
        ['code' => 'V3-H07', 'name' => 'Hoodie Marfil vivo', 'image' => 'hoodie-marfil-vivo', 'price' => 70, 'yoycol_base_code' => '3MHZDM16'],
        ['code' => 'HOODIE-DRAGON-SOMBRA', 'name' => 'Hoodie Dragón sombra', 'image' => 'hoodie-dragon-sombra', 'price' => 70, 'yoycol_base_code' => '3MHZDM16'],
        ['code' => 'H07', 'name' => 'Hoodie Reliquia', 'image' => 'hoodie-reliquia', 'price' => 70, 'yoycol_base_code' => '3MHZDM16'],
        ['code' => 'V3-J09', 'name' => 'Chaqueta Ceniza', 'image' => 'chaqueta-ceniza', 'price' => 70, 'yoycol_base_code' => '3MJKJM03'],
        ['code' => 'GORRA-DRAGON-GRIS', 'name' => 'Gorra Dragón gris', 'image' => 'gorra-dragon-gris', 'price' => 20, 'yoycol_base_code' => '3AMSYS15'],
    ],
    'dragon_photos' => [
        'pair-front' => 'Par, vista frontal',
        'left-side' => 'Lateral izquierdo',
        'right-side' => 'Lateral derecho',
        'pair-back' => 'Par, vista posterior',
        'pair-alternate' => 'Par, vista alternativa',
    ],
    'dragon_wing' => [
        'code' => 'DRAGON-WING',
        'name' => 'Dragon Wing Sneaker',
        'image' => 'dragon-wing/catalog',
        'price' => 179,
    ],
];
