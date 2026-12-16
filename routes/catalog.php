<?php
declare(strict_types=1);
use App\Controllers\Web\CatalogController;
use App\Core\Router;

return static function(Router $router,CatalogController $controller):void {
    $router->add('GET','/katalog-modul',$controller->catalog(...));
    $router->add('GET','/katalog-modul/{id}',$controller->detail(...));
    $router->add('GET','/katalog-modul/{id}/pdf',$controller->pdf(...));
    $router->add('GET','/kategori-akademik',$controller->categories(...));
    $router->add('POST','/kategori-akademik',$controller->createCategory(...));
    $router->add('POST','/kategori-akademik/{type}/{id}',$controller->updateCategory(...));
};
