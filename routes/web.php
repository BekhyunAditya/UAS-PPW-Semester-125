<?php
declare(strict_types=1);

use App\Controllers\Web\WebController;
use App\Core\Response;
use App\Core\Router;

return static function (Router $router, WebController $web): void {
    $router->add('GET', '/', static fn() => Response::redirect('/beranda', 302));
    $router->add('GET', '/beranda', $web->home(...));
    $router->add('GET', '/mentoring-hub', $web->hub(...));
    $router->add('GET', '/katalog-modul', $web->catalog(...));
    $router->add('GET', '/bantuan', $web->help(...));
    $router->add('GET', '/masuk', $web->loginForm(...));
    $router->add('POST', '/masuk', $web->login(...));
    $router->add('POST', '/keluar', $web->logout(...));
    $router->add('GET', '/dashboard', $web->dashboard(...));
    $router->add('GET', '/pengajuan', $web->applications(...));
    $router->add('GET', '/pengajuan/buat', $web->applicationForm(...));
    $router->add('POST', '/pengajuan', $web->createApplication(...));
    $router->add('GET', '/pengajuan/{id}', $web->application(...));
    $router->add('POST', '/pengajuan/{id}/status', $web->transitionApplication(...));
    $router->add('GET', '/sesi', $web->sessions(...));
    $router->add('GET', '/sesi/{id}', $web->session(...));
    $router->add('POST', '/sesi/{id}/status', $web->transitionSession(...));
    $router->add('GET', '/modul', $web->modules(...));
    $router->add('POST', '/modul', $web->createModule(...));
    $router->add('GET', '/modul/{id}', $web->module(...));
    $router->add('POST', '/modul/{id}/ubah', $web->updateModule(...));
    $router->add('POST', '/modul/{id}/hapus', $web->deleteModule(...));
    $router->add('POST', '/modul/{id}/stok', $web->receiveStock(...));
    $router->add('GET', '/modul/{id}/pdf', $web->downloadModulePdf(...));
    $router->add('POST', '/modul/{id}/pdf', $web->uploadModulePdf(...));
    $router->add('GET', '/honor', $web->honors(...));
    $router->add('GET', '/honor/{id}', $web->honor(...));
    $router->add('POST', '/honor/{id}/cairkan', $web->payHonor(...));
    $router->add('GET', '/honor/{id}/bukti-pdf', $web->downloadReceiptPdf(...));
    $router->add('POST', '/honor/{id}/bukti-pdf', $web->uploadReceiptPdf(...));
};
