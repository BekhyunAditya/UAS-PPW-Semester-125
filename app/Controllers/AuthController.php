<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Response;

/**
 * Controller web untuk halaman autentikasi (P2). Saat ini hanya menampilkan
 * halaman statis dari Tim Frontend. Pemrosesan form (masuk, daftar) menyusul
 * dan akan memanggil Api\AuthController lewat Fetch atau method POST di sini.
 */
class AuthController extends Controller
{
    public function landing(): void             { $this->view('auth/Masuk_Atau_Daftar'); }
    public function formMasuk(): void           { $this->view('auth/Masuk'); }
    public function formDaftar(): void          { $this->view('auth/Daftar'); }
    public function formulirPendaftaran(): void { $this->view('auth/Formulir_Pendaftaran'); }
    public function formulirMasukGmail(): void  { $this->view('auth/Formulir_Masuk_Gmail'); }
    public function formulirMasukEmail(): void  { $this->view('auth/Formulir_Masuk_Email'); }

    // POST /keluar  (middleware: auth + csrf)
    public function keluar(): void
    {
        Auth::keluar();
        Response::redirect('/masuk');
    }
}