<?php

return [
    'enabled' => env('MANUAL_MERCH_ENABLED', false),
    // Explicit opt-in. The yoycol_standard rate card is independent of supplier checkout.
    'shipping_mode' => env('MANUAL_MERCH_SHIPPING_MODE'),
    'shipping_cents' => env('MANUAL_MERCH_SHIPPING_CENTS'),
    'quote_minutes' => 15,
];
