<?php

// Product names, artwork and USD prices approved by Reny on December 2, 2026.
// Yoycol blank products and their published sizes approved December 4, 2026.
// Base codes are not custom template or fulfillment SKU IDs.
// Supplier checkout uses explicit YoycolProduct.official_code assignments.
// Manual PayPal checkout uses the approved codes and sizes directly.
return [
    'yoycol_bases' => [
        '3MTXZB23' => ['sizes' => ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL']],
        '3MHZDM16' => ['sizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL']],
        '3MJKJM03' => [
            'sizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL'],
            'note' => 'Forro interior naranja',
        ],
        '3AMSYS15' => ['sizes' => ['M']],
    ],
    'products' => [
        ['code' => 'V3-T07', 'name' => 'Camiseta Marfil vivo', 'image' => 'camiseta-marfil-vivo', 'price' => 40, 'yoycol_base_code' => '3MTXZB23'],
        ['code' => 'V3-T02', 'name' => 'Camiseta Dragón sombra', 'image' => 'camiseta-dragon-sombra', 'price' => 40, 'yoycol_base_code' => '3MTXZB23'],
        ['code' => 'T02', 'name' => 'Camiseta Luna roja', 'image' => 'camiseta-luna-roja', 'price' => 40, 'yoycol_base_code' => '3MTXZB23'],
        ['code' => 'V3-H07', 'name' => 'Hoodie Marfil vivo', 'image' => 'hoodie-marfil-vivo', 'price' => 70, 'yoycol_base_code' => '3MHZDM16'],
        ['code' => 'H07', 'name' => 'Hoodie Reliquia', 'image' => 'hoodie-reliquia', 'price' => 70, 'yoycol_base_code' => '3MHZDM16'],
        ['code' => 'V3-J09', 'name' => 'Chaqueta Ceniza', 'image' => 'chaqueta-ceniza', 'price' => 70, 'yoycol_base_code' => '3MJKJM03'],
        ['code' => 'GORRA-DRAGON-GRIS', 'name' => 'Gorra Dragón gris', 'image' => 'gorra-dragon-gris', 'price' => 20, 'yoycol_base_code' => '3AMSYS15'],
    ],
    'dragon_wing' => [
        'code' => 'DRAGON-WING',
        'name' => 'Dragon Wing Sneaker',
        'image' => 'dragon-wing/catalog',
        'price' => 179,
    ],
];
