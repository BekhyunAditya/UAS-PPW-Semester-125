<?php

class KeranjangModel
{
    private const MAKS_JUMLAH = 20;

    private static function mulai(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }
    }

    public static function tambah(string $idMenu, int $jumlah): bool
    {
        self::mulai();
        $menu = MenuModel::cari($idMenu);
        if ($menu === null || !$menu['tersedia']) {
            return false;
        }
        $jumlah  = max(1, min(self::MAKS_JUMLAH, $jumlah));
        $sekarang = $_SESSION['keranjang'][$idMenu] ?? 0;
        $_SESSION['keranjang'][$idMenu] = min(self::MAKS_JUMLAH, $sekarang + $jumlah);
        return true;
    }

  
    public static function hapus(string $idMenu): void
    {
        self::mulai();
        unset($_SESSION['keranjang'][$idMenu]);
    }

    public static function kosongkan(): void
    {
        self::mulai();
        $_SESSION['keranjang'] = [];
    }

    public static function idMenu(): array
    {
        self::mulai();
        return array_map('strval', array_keys($_SESSION['keranjang']));
    }

    
    public static function isi(): array
    {
        self::mulai();
        $hasil = [];
        foreach ($_SESSION['keranjang'] as $id => $jumlah) {
            $menu = MenuModel::cari((string) $id);
            if ($menu !== null) {
                $hasil[] = ['menu' => $menu, 'jumlah' => (int) $jumlah];
            }
        }
        return $hasil;
    }

    
    public static function jumlahItem(): int
    {
        $total = 0;
        foreach (self::isi() as $item) {
            $total += $item['jumlah'];
        }
        return $total;
    }

   
    public static function totalHarga(): int
    {
        $total = 0;
        foreach (self::isi() as $item) {
            $total += $item['menu']['harga'] * $item['jumlah'];
        }
        return $total;
    }
}