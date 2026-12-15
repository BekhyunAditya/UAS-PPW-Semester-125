<?php

class KeranjangController extends Controller
{
    public function index(): void
    {
        wajibLogin();
        $this->render('keranjang/index', [
            'title'        => 'Keranjang - SantapIn',
            'items'        => KeranjangModel::isi(),
            'jmlKeranjang' => KeranjangModel::jumlahItem(),
        ]);
    }

    public function checkout(): void
    {
        wajibLogin();
        $kiriman = (isset($_POST['jumlah']) && is_array($_POST['jumlah'])) ? $_POST['jumlah'] : [];
        $jumlah  = [];
        foreach (KeranjangModel::idMenu() as $id) {
            if (isset($kiriman[$id])) {
                $jumlah[$id] = $kiriman[$id];
            }
        }

        $kode = PesananModel::buat($jumlah);
        if ($kode !== null) {
            KeranjangModel::kosongkan();
        }

        header('Location: ' . url($kode === null ? '/keranjang' : '/pesanan'));
        exit;
    }

    public function hapus(): void
    {
        wajibLogin();
        KeranjangModel::hapus((string) ($_POST['menu_id'] ?? ''));
        header('Location: ' . url('/keranjang'));
        exit;
    }
}