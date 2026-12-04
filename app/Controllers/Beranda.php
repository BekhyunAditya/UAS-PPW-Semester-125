<?php
namespace App\Controllers;

use App\Core\Controller;

class BerandaController extends Controller
{
    // GET / dan GET /masuk -> menampilkan halaman dari Tim Frontend
    public function index(): void
    {
        $this->view('auth/Masuk_Atau_Daftar');
    }
}