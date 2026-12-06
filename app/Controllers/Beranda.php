<?php
namespace App\Controllers;

use App\Core\Controller;

class BerandaController extends Controller
{
    // GET /beranda (P1). Sesuaikan nama folder dengan lokasi file beranda.html yang sebenarnya.
    public function index(): void
    {
        $this->view('customer/beranda');
    }
}