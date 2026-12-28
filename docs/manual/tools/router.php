<?php

// php -S (variables_order=GPCS) tidak mengisi $_ENV, padahal Laravel membaca LARAVEL_STORAGE_PATH dari sana.
$storage = getenv('LARAVEL_STORAGE_PATH');
$_ENV['LARAVEL_STORAGE_PATH'] = $_SERVER['LARAVEL_STORAGE_PATH'] = $storage;

// public/storage menunjuk ke storage aplikasi; file publik instance demo dilayani dari storage demo.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (str_starts_with($path, '/storage/') && ! str_contains($path, '..')) {
    $file = $storage.'/app/public/'.substr($path, strlen('/storage/'));
    if (! is_file($file)) {
        http_response_code(404);

        return true;
    }
    header('Content-Type: '.(mime_content_type($file) ?: 'application/octet-stream'));
    readfile($file);

    return true;
}

// server.php mengembalikan false untuk file statis; nilai itu harus diteruskan ke php -S.
return require __DIR__.'/../../../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
