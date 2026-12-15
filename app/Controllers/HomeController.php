<?php

class HomeController extends Controller
{
    private const LANGKAH = [
        1 => 'Pilih',
        2 => 'Checkout',
        3 => 'Ambil',
    ];

    public function index(): void
    {
        $this->render('home/cover', [
            'title'   => 'SantapIn - Pesan Makanan Kantin Kampus',
            'langkah' => self::LANGKAH,
        ]);
    }

    public function beranda(): void
    {
        wajibLogin();
        $this->render('home/beranda', [
            'title'    => 'Beranda - SantapIn',
            'langkah'  => self::LANGKAH,
            'kelompok' => MenuModel::perKategori(),
            'jmlKeranjang' => KeranjangModel::jumlahItem(),
        ]);
    }
}