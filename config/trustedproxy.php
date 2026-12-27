<?php

return [
    /*
     * Alamat reverse proxy/CDN di depan aplikasi, dipisah koma (dibaca middleware TrustProxies bawaan Laravel).
     * Kosong = tidak ada proxy. Jangan pakai "*" kecuali server hanya bisa dijangkau lewat proxy tersebut.
     */
    'proxies' => env('TRUSTED_PROXIES'),
];
