<?php
declare(strict_types=1);

use App\Controllers\Api\ApiController;
use App\Controllers\Web\WebController;
use App\Core\Database;
use App\Core\HttpError;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\Auth;
use App\Middleware\Session;

require dirname(__DIR__) . '/app/autoload.php';
require dirname(__DIR__) . '/app/Helpers/view.php';

ini_set('display_errors', '0');
date_default_timezone_set('UTC');

$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$inferredBase = str_ends_with($script, '/index.php') ? substr($script, 0, -strlen('/index.php')) : '';
$base = rtrim(getenv('ACADEMIC_CARE_BASE') ?: $inferredBase, '/');
define('APP_BASE', $base);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
    $path = substr($path, strlen($base));
}
$path = rtrim($path, '/') ?: '/';
$api = $path === '/api' || str_starts_with($path, '/api/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$actor = null;
try {
    Session::start($base);
    $db = Database::connect();
    $auth = new Auth($db);
    $actor = $auth->current();
    $router = new Router();
    if ($api) {
        (require dirname(__DIR__) . '/routes/api.php')($router, new ApiController($db, $actor));
    } else {
        (require dirname(__DIR__) . '/routes/web.php')($router, new WebController($db, $auth, $actor));
        (require dirname(__DIR__) . '/routes/accounts.php')($router, new \App\Controllers\Web\AccountController($db,$actor));
        (require dirname(__DIR__) . '/routes/help.php')($router, new \App\Controllers\Web\HelpController($db,$actor));
        (require dirname(__DIR__) . '/routes/catalog.php')($router, new \App\Controllers\Web\CatalogController($db,$actor));
    }
    $router->dispatch($method, $path);
} catch (Throwable $exception) {
    if ($exception instanceof HttpError) {
        $error = $exception;
    } else {
        $incident = bin2hex(random_bytes(4));
        error_log(sprintf('Academic Care [%s] %s (%s:%d)', $incident, get_class($exception),
            basename($exception->getFile()), $exception->getLine()));
        $error = new HttpError(500, 'KESALAHAN_SERVER', 'Terjadi kesalahan pada server. Kode laporan ' . $incident . '.');
    }
    if ($api) {
        Response::jsonError($error);
    } elseif ($error->status === 401) {
        Response::redirect('/masuk', 302);
    } else {
        http_response_code($error->status);
        $statusCode = $error->status;
        $message = $error->getMessage();
        try {
            Response::view('error', 'Kesalahan ' . $statusCode, compact('statusCode', 'message'), $actor);
        } catch (Throwable) {
            header('Content-Type: text/plain; charset=utf-8');
            echo $statusCode, ' ', $message;
        }
    }
}
