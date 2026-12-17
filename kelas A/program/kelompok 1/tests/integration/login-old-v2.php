<?php
declare(strict_types=1);
ob_start();
require dirname(__DIR__).'/bootstrap.php';
require dirname(__DIR__,2).'/app/Helpers/view.php';
require dirname(__DIR__,2).'/app/Core/Database.php';
$db=App\Core\Database::connect();
$_SESSION=[];
$_POST=['_csrf'=>App\Middleware\Session::token(),'email'=>'wrong','password'=>'SecretOld123','password_confirmation'=>'SecretConfirm123','old_password'=>'SecretPast123','token'=>'SecretToken123','password_hash'=>'SecretHash123'];
$controller=new App\Controllers\Web\WebController($db,new App\Middleware\Auth($db),null);
$controller->login();
foreach(['password','password_confirmation','old_password','token','password_hash'] as $key)check(!array_key_exists($key,$_SESSION['old']??[]),'Login errors never persist '.$key);
ob_end_flush();
