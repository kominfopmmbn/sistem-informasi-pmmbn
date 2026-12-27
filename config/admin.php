<?php

return [
    /*
     * Akun Administrator pertama, dipakai AdminUserSeeder.
     * Di production password wajib diisi; di lingkungan lain dibuat acak dan ditampilkan bila kosong.
     */
    'seed' => [
        'name' => env('ADMIN_NAME', 'Admin PMMBN'),
        'email' => env('ADMIN_EMAIL', 'admin@pmmbn.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
