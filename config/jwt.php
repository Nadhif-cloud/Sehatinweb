<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JWT Signing Secret
    |--------------------------------------------------------------------------
    |
    | Kunci rahasia untuk menandatangani JSON Web Token menggunakan algoritma
    | HMAC-SHA256 (HS256). Jika JWT_SECRET belum diisi pada .env, sistem
    | menggunakan APP_KEY aplikasi sebagai fallback aman.
    |
    */
    'secret' => env('JWT_SECRET', env('APP_KEY')),

    /*
    |--------------------------------------------------------------------------
    | Token Time-To-Live (Detik)
    |--------------------------------------------------------------------------
    |
    | Masa berlaku access_token dalam satuan detik (default: 3600 = 1 jam).
    |
    */
    'ttl' => (int) env('JWT_TTL', 3600),

    /*
    |--------------------------------------------------------------------------
    | Hashing Algorithm
    |--------------------------------------------------------------------------
    */
    'algo' => 'HS256',
];
