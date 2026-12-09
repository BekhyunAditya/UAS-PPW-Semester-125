<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Response;

/**
 * Controller web untuk halaman autentikasi (P2). Halaman statis dari Tim Frontend.
 * Pemrosesan login dan daftar dilakukan lewat Fetch ke Api\AuthController.
 */
class AuthController extends Controller
{
    public function landing(): void             { $this->view('auth/Masuk_Atau_Daftar'); }
    public function formMasuk(): void           { $this->view('auth/Masuk'); }
    public function formDaftar(): void          { $this->view('auth/Daftar'); }
    public function formulirPendaftaran(): void { $this->view('auth/Formulir_Pendaftaran'); }
    public function formulirMasukGmail(): void  { $this->view('auth/Formulir_Masuk_Gmail'); }
    public function formulirMasukEmail(): void  { $this->view('auth/Formulir_Masuk_Email'); }
    public function berhasilDaftar(): void      { $this->view('auth/Halaman_Berhasil_Daftar'); }
    public function masukBerhasil(): void       { $this->view('auth/Masuk_ke_beranda'); }

    // POST /keluar  (middleware: auth + csrf). Dipakai form di halaman .php.
    public function keluar(): void
    {
        Auth::keluar();
        Response::redirect('/masuk');
    }
}