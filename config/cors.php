<?php

// Pengaturan CORS supaya frontend dari alamat lain boleh mengakses API Laravel.
return [
    // Daftar alamat API yang diizinkan lintas origin.
    'paths' => ['api/*', 'data/program.json', 'sanctum/csrf-cookie'],

    // Semua method HTTP (GET, POST, PUT, DELETE) diperbolehkan.
    'allowed_methods' => ['*'],

    // Task 1: Alamat frontend yang boleh mengambil data dari server ini.
    'allowed_origins' => [
        'http://localhost:3000',
        'http://127.0.0.1:3000',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:5500',
        'http://127.0.0.1:5500',
        'http://localhost:8000',
        'http://127.0.0.1:8000',
        'https://sehatinweb.wasmer.app',
    ],

    'allowed_origins_patterns' => [],

    // Semua header request (seperti Authorization dan Content-Type) diizinkan.
    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
