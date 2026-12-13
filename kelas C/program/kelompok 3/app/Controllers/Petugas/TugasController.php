<?php
namespace App\Controllers\Petugas;

use App\Core\Auth;
use App\Core\Controller;

/**
 * Halaman Petugas (T1). Sementara berupa placeholder agar login petugas
 * punya tujuan yang valid. Isi sebenarnya (daftar tugas) menyusul di Fase 1.
 */
class TugasController extends Controller
{
    // GET /petugas/tugas  (middleware: auth + role:petugas ada di route)
    public function index(): void
    {
        $this->view('petugas/tugas/index', ['pengguna' => Auth::pengguna()]);
    }
}