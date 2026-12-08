<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JWT Secret
    |--------------------------------------------------------------------------
    |
    | Kunci rahasia untuk menandatangani token (algoritma HS256). Nilai ini
    | harus acak dan tidak boleh dibagikan. Jalankan `php artisan jwt:secret`
    | untuk membuat nilainya secara otomatis.
    |
    */

    'secret' => env('JWT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku Token (detik)
    |--------------------------------------------------------------------------
    */

    'ttl' => (int) env('JWT_TTL', 60 * 60 * 8),

    /*
    |--------------------------------------------------------------------------
    | Issuer
    |--------------------------------------------------------------------------
    */

    'issuer' => env('JWT_ISSUER', env('APP_NAME', 'tugasWeb')),

    /*
    |--------------------------------------------------------------------------
    | Nama Cookie
    |--------------------------------------------------------------------------
    |
    | Token JWT disimpan pada cookie HttpOnly agar halaman web (Blade) bisa
    | dilindungi middleware, sementara API tetap menerima header Bearer.
    |
    */

    'cookie' => env('JWT_COOKIE', 'jwt_token'),
];
