<?php

use Spatie\LaravelPdf\Caching\DefaultPdfCache;

// Hanya bagian yang berbeda dari bawaan paket; selebihnya digabung dari vendor/spatie/laravel-pdf/config.
return [
    'cache' => [
        'class' => DefaultPdfCache::class,
        'automatic' => false,
        // Jangan pakai store `database`: isi PDF biner tidak bisa disimpan di kolom teks MySQL.
        'store' => env('LARAVEL_PDF_CACHE_STORE', 'file'),
        'prefix' => 'laravel-pdf',
        'ttl' => 60 * 60 * 24,
    ],
];
