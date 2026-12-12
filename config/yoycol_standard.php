<?php

// USD cents [first item, each additional item] from the Standard Shipping tab
// of https://www.yoycol.com/product_detail/{base}, checked 2026-12-12.
// All approved sizes of each base share these rates. See docs/manual-merch-paypal.md.
// Only listed destinations qualify. Never substitute another service or a zero rate.
return [
    '3MTXZB23' => [
        'US' => [1099, 606],
        'GB/DE/FR' => [857, 364],
        'Canada' => [1006, 404],
        'Australia' => [1249, 426],
        'A area' => [1192, 595],
        'B area' => [1211, 635],
        'C area' => [2153, 1036],
    ],
    '3MHZDM16' => [
        'US' => [2014, 1754],
        'GB/DE/FR' => [1359, 1098],
        'Canada' => [1700, 1098],
        'Australia' => [2008, 1266],
        'A area' => [2211, 1614],
        'B area' => [2299, 1723],
        'C area' => [3928, 2811],
    ],
    '3MJKJM03' => [
        'US' => [2071, 1836],
        'GB/DE/FR' => [1385, 1149],
        'Canada' => [1693, 1149],
        'Australia' => [1996, 1325],
        'A area' => [2229, 1689],
        'B area' => [2324, 1804],
        'C area' => [3953, 2943],
    ],
    '3AMSYS15' => [
        'US' => [812, 351],
        'GB/DE/FR' => [692, 165],
        'Canada' => [804, 202],
        'Australia' => [1116, 133],
        'A area' => [895, 297],
        'B area' => [893, 317],
        'C area' => [1635, 518],
    ],
];
