<?php

// php -S (variables_order=GPCS) tidak mengisi $_ENV, padahal Laravel membaca LARAVEL_STORAGE_PATH dari sana.
$_ENV['LARAVEL_STORAGE_PATH'] = $_SERVER['LARAVEL_STORAGE_PATH'] = getenv('LARAVEL_STORAGE_PATH');

require __DIR__.'/../../../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
