<?php
declare(strict_types=1);

use App\Controllers\Web\HelpController;
use App\Core\Router;

return static function(Router $router, HelpController $help): void {
    $router->add('GET','/faq',$help->faq(...));
    $router->add('GET','/kelola-faq',$help->manageFaq(...));
    $router->add('POST','/kelola-faq',$help->createFaq(...));
    $router->add('POST','/kelola-faq/kategori',$help->saveFaqCategory(...));
    $router->add('POST','/kelola-faq/{id}',$help->updateFaq(...));
    $router->add('GET','/pusat-bantuan',$help->help(...));
    $router->add('GET','/bantuan',$help->tickets(...));
    $router->add('POST','/bantuan',$help->createTicket(...));
    $router->add('GET','/bantuan/{id}',$help->ticket(...));
    $router->add('POST','/bantuan/{id}/balas',$help->reply(...));
    $router->add('POST','/bantuan/{id}/status',$help->transition(...));
    $router->add('POST','/bantuan/{id}/tugaskan',$help->assign(...));
};
