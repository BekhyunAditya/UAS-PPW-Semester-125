<?php
namespace App\Controllers;

use App\Core\Controller;

/** Halaman hukum yang tampil untuk semua orang. */
class LegalController extends Controller
{
    public function ketentuan(): void { $this->view('legal/Ketentuan_Layanan'); }
    public function privasi(): void   { $this->view('legal/Kebijakan_Privasi'); }
}