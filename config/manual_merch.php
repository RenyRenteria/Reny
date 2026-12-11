<?php

return [
    'enabled' => env('MANUAL_MERCH_ENABLED', false),
    // Set only after the merchant confirms how shipping will be charged.
    'shipping_mode' => env('MANUAL_MERCH_SHIPPING_MODE'),
    'shipping_cents' => env('MANUAL_MERCH_SHIPPING_CENTS'),
    'quote_minutes' => 15,
];
