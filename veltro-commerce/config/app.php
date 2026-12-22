<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

return [
    'name'            => env('APP_NAME', 'Veltro Commerce'),
    'tagline'         => env('APP_TAGLINE', 'Ferramentas, Materiais & Equipamentos'),
    'url'             => rtrim(env('APP_URL', 'http://localhost:8080'), '/'),
    'env'             => env('APP_ENV', 'local'),
    'debug'           => env('APP_DEBUG', 'false') === 'true',
    'store_city'      => env('STORE_CITY', 'Cidade Exemplo, UF'),
    'store_phone'     => env('STORE_PHONE', '(00) 90000-0000'),
    'whatsapp_number' => preg_replace('/\D/', '', env('STORE_WHATSAPP_NUMBER', '')),
    'store_email'     => env('STORE_EMAIL', 'contato@veltro.example'),
    'maps_url'        => env('STORE_MAPS_URL', ''),
];
