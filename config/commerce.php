<?php

return [
    'ssl_store' => env('SSLCOMMERZ_STORE_ID'),
    'ssl_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
    'ssl_host' => env('SSLCOMMERZ_LIVE', false) ? 'securepay.sslcommerz.com' : 'sandbox.sslcommerz.com',
    'courier_key' => env('STEADFAST_API_KEY'),
    'courier_secret' => env('STEADFAST_SECRET_KEY'),
];
