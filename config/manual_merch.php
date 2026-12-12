<?php

$mode = env('MANUAL_MERCH_SHIPPING_MODE');
$mode = blank($mode) ? 'yoycol_standard' : $mode;

// Only the approved rate card opens automatically. Preserve an explicit pause
// and installations that already use the supplier checkout.
$defaultEnabled = $mode === 'yoycol_standard' && ! env('YOYCOL_ENABLED', false);

return [
    'enabled' => filter_var(env('MANUAL_MERCH_ENABLED', $defaultEnabled), FILTER_VALIDATE_BOOLEAN),
    'shipping_mode' => $mode,
    'shipping_cents' => env('MANUAL_MERCH_SHIPPING_CENTS'),
    'quote_minutes' => 15,
];
