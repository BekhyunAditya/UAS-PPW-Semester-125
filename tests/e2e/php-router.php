<?php
declare(strict_types=1);

$public = dirname(__DIR__, 2) . '/public';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = realpath($public . $path);
if (is_string($file) && str_starts_with(str_replace('\\', '/', $file), str_replace('\\', '/', $public) . '/')
    && is_file($file) && preg_match('~^/(css|js|assets)/~', $path)) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $public . '/index.php';
