<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Abaikan peringatan E_DEPRECATED pada PHP 8.6 agar tidak memicu ErrorException
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if ($severity === E_DEPRECATED) {
        return true;
    }

    return false;
});

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());