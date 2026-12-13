<?php
namespace App\Controllers;

use App\Core\Controller;

/**
 * Halaman pemesanan (P4) yang dibuat bertahap oleh Tim Frontend.
 * Saat form sudah satu halaman dengan estimasi harga, ketiga method ini
 * diganti satu method buat() sesuai rancangan.
 */
class PesananController extends Controller
{
    public function bookingRumah(): void   { $this->view('pages/Booking_Milih_Rumah'); }
    public function bookingKondisi(): void { $this->view('pages/Booking_Kondisi_Rumah'); }
    public function bookingUkuran(): void  { $this->view('pages/Booking_Besar_Rumah'); }
    public function bookingAlamat(): void  { $this->view('pages/Booking_Alamat'); }
    public function bookingKonfirmasi(): void { $this->view('pages/Booking_Konfirmasi'); }
}