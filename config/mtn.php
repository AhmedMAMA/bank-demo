<?php

return [
    // Version exclusivement sandbox : aucune URL de production n'est acceptée.
    'enabled' => (bool) env('MTN_ENABLED', true),
    'base_url' => env('MTN_BASE_URL', 'https://sandbox.momodeveloper.mtn.com'),
    'target_environment' => 'sandbox',
    'subscription_key' => env('MTN_SUBSCRIPTION_KEY'),
    'api_user' => env('MTN_API_USER'),
    'api_key' => env('MTN_API_KEY'),
    'currency' => 'EUR',
    'link_minutes' => 10,
];
