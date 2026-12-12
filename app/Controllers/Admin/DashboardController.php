<?php
namespace App\Controllers\Admin;

use App\Core\Controller;

/**
 * Halaman Admin (Pesanan, Penugasan, Karyawan, Gudang).
 */
class DashboardController extends Controller
{
    // GET /admin/dashboard  (middleware: auth + role:admin ada di route)
    public function index(): void
    {
        $this->view('admin/Dashboard_Admin_Pesanan');
    }

    // GET /admin/pesanan
    public function pesanan(): void
    {
        $this->view('admin/Dashboard_Admin_Pesanan');
    }

    // GET /admin/penugasan
    public function penugasan(): void
    {
        $this->view('admin/Dashboard_Admin_Penugasan');
    }

    // GET /admin/karyawan
    public function karyawan(): void
    {
        $this->view('admin/Dashboard_Admin_Karyawan');
    }

    // GET /admin/gudang
    public function gudang(): void
    {
        $this->view('admin/Dashboard_Admin_Gudang');
    }
}
