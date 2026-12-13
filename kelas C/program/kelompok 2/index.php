
<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

if ($path === '/') {
    header('Location: /pn/index.html');
    exit;
}

require __DIR__ . '/public/index.php';
