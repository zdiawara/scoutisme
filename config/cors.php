<?php

$stateful = array_values(array_filter(array_map('trim', explode(',', (string) env(
    'SANCTUM_STATEFUL_DOMAINS',
    'localhost,localhost:9025,localhost:4000,127.0.0.1,127.0.0.1:8000,::1'
)))));

$frontendUrl = env('FRONTEND_URL', env('APP_URL'));
$origins = [];

foreach ($stateful as $domain) {
    if ($domain === '') {
        continue;
    }
    if (str_starts_with($domain, 'http://') || str_starts_with($domain, 'https://')) {
        $origins[] = rtrim($domain, '/');
        continue;
    }
    $origins[] = 'http://' . $domain;
    $origins[] = 'https://' . $domain;
}

if (!empty($frontendUrl)) {
    $origins[] = rtrim($frontendUrl, '/');
}

$origins = array_values(array_unique(array_filter($origins)));

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'login/*', 'auth/*', 'register', 'forgot-password', 'reset-password', 'set-password', 'verify-reset-token', 'logout', 'me', 'update-password'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
