<?php

class PesananController extends Controller
{
   
    public function index(): void
    {
        wajibLogin();
        $tab = (($_GET['tab'] ?? '') === 'riwayat') ? 'riwayat' : 'aktif';

        $this->render('pesanan/index', [
            'title'        => 'Pesanan Saya - SantapIn',
            'tab'          => $tab,
            'aktif'        => PesananModel::aktif(),
            'riwayat'      => PesananModel::riwayat(),
            'jmlKeranjang' => KeranjangModel::jumlahItem(),
        ]);
    }

   
    public function batal(): void
    {
        wajibLogin();
        PesananModel::ubahStatus((string) ($_POST['kode'] ?? ''), PesananModel::DIBATALKAN);
        header('Location: ' . url('/pesanan'));
        exit;
    }

    public function selesai(): void
    {
        wajibLogin();
        $kode = (string) ($_POST['kode'] ?? '');
        $ok   = PesananModel::ubahStatus($kode, PesananModel::SELESAI);

        header('Location: ' . url($ok ? '/pesanan/sukses?kode=' . urlencode($kode) : '/pesanan'));
        exit;
    }

   
    public function sukses(): void
    {
        wajibLogin();
        $pesanan = PesananModel::cari((string) ($_GET['kode'] ?? ''));

       
        if ($pesanan === null || $pesanan['status'] !== PesananModel::SELESAI) {
            header('Location: ' . url('/pesanan'));
            exit;
        }

        $this->render('pesanan/sukses', [
            'title'        => 'Pesanan Selesai - SantapIn',
            'pesanan'      => $pesanan,
            'jmlKeranjang' => KeranjangModel::jumlahItem(),
        ]);
    }
}