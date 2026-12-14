<?php

return [
    'ssl_store' => env('SSLCOMMERZ_STORE_ID'),
    'ssl_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
    'ssl_host' => env('SSLCOMMERZ_LIVE', false) ? 'securepay.sslcommerz.com' : 'sandbox.sslcommerz.com',
    'courier_key' => env('STEADFAST_API_KEY'),
    'courier_secret' => env('STEADFAST_SECRET_KEY'),
    'repeat_order_window_minutes' => (int) env('REPEAT_ORDER_WINDOW_MINUTES', 15),
    'meta_pixel_id' => env('META_PIXEL_ID'),
    'meta_access_token' => env('META_CONVERSIONS_TOKEN'),
    'meta_graph_version' => env('META_GRAPH_VERSION', 'v24.0'),
    'tiktok_pixel_id' => env('TIKTOK_PIXEL_ID'),
    'tiktok_access_token' => env('TIKTOK_EVENTS_TOKEN'),
    'delivery_inside_paisa' => (int) env('DELIVERY_INSIDE_PAISA', 7000),
    'delivery_outside_paisa' => (int) env('DELIVERY_OUTSIDE_PAISA', 13000),
];
