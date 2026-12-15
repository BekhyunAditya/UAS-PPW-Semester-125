<?php
$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$method = $_SERVER['REQUEST_METHOD'];

if (strpos($url, 'api/') === 0) {
    $api = new ApiController();
    $segments = explode('/', $url); 
    $resource = $segments[1] ?? '';
    $id = $segments[2] ?? null;
    $action = $segments[3] ?? null;

    if ($resource === 'books') {
        if ($method === 'GET') $api->getBooks();
        elseif ($method === 'POST') $api->createBook();
        elseif ($method === 'PUT' && $id) $api->updateBook($id);
        elseif ($method === 'DELETE' && $id) $api->deleteBook($id);
        else $api->sendJson(405, ['status' => 'error', 'message' => 'Metode HTTP tidak diizinkan']);
    } elseif ($resource === 'loans') {
        if ($method === 'POST') $api->borrowBook();
        elseif ($method === 'PUT' && $id && $action === 'return') $api->returnBook($id);
        else $api->sendJson(405, ['status' => 'error', 'message' => 'Metode HTTP tidak diizinkan']);
    } else {
        $api->sendJson(404, ['status' => 'error', 'message' => 'Endpoint REST API tidak ditemukan']);
    }
    exit;
}

$authController = new AuthController();
$bookController = new BookController();
$loanController = new LoanController();
$petugasController = new PetugasController();

switch ($url) {
    case '':
    case 'login':
        if ($method === 'POST') $authController->login();
        else $authController->showLogin();
        break;
    case 'register':
        if ($method === 'POST') $authController->register();
        else $authController->showRegister();
        break;
    case 'logout':
        $authController->logout();
        break;

    case 'books':
        $bookController->index();
        break;
    case 'loans':
        $loanController->index();
        break;
    case 'loans/borrow':
        if ($method === 'POST') $loanController->borrow();
        break;

    case 'petugas/dashboard':
        $petugasController->dashboard();
        break;
    case 'petugas/return':
        if ($method === 'POST') $petugasController->confirmReturn();
        break;
    case 'petugas/books/store':
        if ($method === 'POST') $petugasController->storeBook();
        break;
    case 'petugas/books/add-stock':
        if ($method === 'POST') $petugasController->addStock();
        break;

    default:
        http_response_code(404);
        echo "404 - Halaman tidak ditemukan";
        break;
}
