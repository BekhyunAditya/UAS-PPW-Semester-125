<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;

/**
 * Halaman Admin. Sementara placeholder agar login admin punya tujuan yang valid.
 */
class DashboardController extends Controller
{
    // GET /admin/dashboard  (middleware: auth + role:admin ada di route)
    public function index(): void
    {
        $this->view('admin/dashboard', ['pengguna' => Auth::pengguna()]);
    }
}
