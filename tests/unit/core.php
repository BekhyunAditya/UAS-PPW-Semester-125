<?php
declare(strict_types=1);

ob_start();

use App\Core\HttpError;
use App\Core\Input;
use App\Core\Router;

$bootstrap = dirname(__DIR__, 2) . '/app/autoload.php';
if (!is_file($bootstrap)) {
    fwrite(STDERR, "FAIL: bootstrap Core belum tersedia\n");
    exit(1);
}
require $bootstrap;

$checks = 0;
function expect(bool $condition, string $name): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($name);
    }
    $checks++;
    echo "PASS $name\n";
}

expect(Input::id('4294967295') === 4294967295, 'ID unsigned maksimum');
foreach (['0', '-1', '1.5', '4294967296'] as $invalid) {
    try {
        Input::id($invalid);
        expect(false, 'ID di luar batas ditolak');
    } catch (HttpError $error) {
        expect($error->status === 422 && isset($error->fields['id']), "ID ditolak: $invalid");
    }
}
expect(Input::json('{}') === [], 'JSON objek kosong');
foreach (['[]', 'null', '{'] as $invalid) {
    try {
        Input::json($invalid);
        expect(false, 'Body JSON tidak sesuai ditolak');
    } catch (HttpError $error) {
        expect($error->status === 400 && $error->errorCode === 'JSON_RUSAK', 'JSON bukan objek atau rusak ditolak');
    }
}
$router = new Router();
$router->add('GET', '/pengajuan/{id}', static fn(string $id): string => $id);
expect($router->dispatch('GET', '/pengajuan/12') === '12', 'Route dinamis');
try {
    $router->dispatch('POST', '/pengajuan/12');
    expect(false, 'Method keliru ditolak');
} catch (HttpError $error) {
    expect($error->status === 405, 'Method keliru ditolak');
}
echo "$checks pemeriksaan Core lulus\n";
