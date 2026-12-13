<?php
namespace App\Controllers\Api;

use App\Core\Controller;

class PingController extends Controller
{
    // GET /api/ping -> cek bahwa jalur API berfungsi
    public function index(): void
    {
        $this->sukses('Kleanly API aktif', ['waktu' => date('Y-m-d H:i:s')]);
    }
}