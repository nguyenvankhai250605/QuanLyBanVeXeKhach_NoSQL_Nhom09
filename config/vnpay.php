<?php

return [
    // This integration deliberately targets Sandbox only.
    'tmn_code' => env('VNPAY_TMN_CODE', ''),
    'hash_secret' => env('VNPAY_HASH_SECRET', ''),
    'return_url' => env('VNPAY_RETURN_URL'),
    'expire_minutes' => 15,
    'allow_simulation' => (bool) env('PAYMENT_ALLOW_SIMULATION', false),
];
