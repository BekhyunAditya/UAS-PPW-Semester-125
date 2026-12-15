<?php
declare(strict_types=1);

session_start();
define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/Core/Core.php';
require BASE_PATH . '/config/database.php';
require BASE_PATH . '/app/Models/UserModel.php';
require BASE_PATH . '/app/Models/MenuModel.php';
require BASE_PATH . '/app/Models/KeranjangModel.php';
require BASE_PATH . '/app/Models/PesananModel.php';
require BASE_PATH . '/app/Controllers/HomeController.php';
require BASE_PATH . '/app/Controllers/MenuController.php';
require BASE_PATH . '/app/Controllers/KeranjangController.php';
require BASE_PATH . '/app/Controllers/PesananController.php';
require BASE_PATH . '/app/Controllers/AuthController.php';
require BASE_PATH . '/app/Controllers/ApiController.php';

$router = new Router();
require BASE_PATH . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
