<?php
declare(strict_types=1);

use App\Controllers\Api\ApiController;
use App\Core\Router;

return static function (Router $router, ApiController $api): void {
    $router->add('POST', '/api/pengajuan', $api->create(...));
    $router->add('GET', '/api/pengajuan/{id}', $api->detail(...));
    $router->add('PATCH', '/api/pengajuan/{id}/status', $api->transitionApplication(...));
    $router->add('PATCH', '/api/sesi/{id}/status', $api->transitionSession(...));
};
