<?php
declare(strict_types=1);

use App\Controllers\Web\AccountController;
use App\Core\Router;

return static function (Router $router, AccountController $accounts): void {
    $router->add('GET', '/daftar', $accounts->registerForm(...));
    $router->add('POST', '/daftar', $accounts->register(...));
    $router->add('GET', '/profil', $accounts->profile(...));
    $router->add('POST', '/profil', $accounts->updateProfile(...));
    $router->add('POST', '/profil/password', $accounts->changePassword(...));
    $router->add('GET', '/pengguna', $accounts->users(...));
    $router->add('POST', '/pengguna', $accounts->createUser(...));
    $router->add('GET', '/pengguna/{id}', $accounts->user(...));
    $router->add('POST', '/pengguna/{id}/ubah', $accounts->updateUser(...));
    $router->add('POST', '/pengguna/{id}/reset', $accounts->issueReset(...));
    $router->add('GET', '/reset-password', $accounts->resetForm(...));
    $router->add('POST', '/reset-password', $accounts->resetPassword(...));
    $router->add('GET', '/audit-log', $accounts->audit(...));
};
