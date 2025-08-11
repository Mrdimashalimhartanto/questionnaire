<?php

return [

  /*
  |--------------------------------------------------------------------------
  | CORS Configuration
  |--------------------------------------------------------------------------
  | Izinkan Next.js kamu mengakses endpoint API Laravel.
  | Ganti allowed_origins sesuai domain kamu (local & Vercel).
  */
  'cors' => [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
      'http://localhost:3000',
      'https://questionnaire-v2.vercel.app',
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
  ],
];
