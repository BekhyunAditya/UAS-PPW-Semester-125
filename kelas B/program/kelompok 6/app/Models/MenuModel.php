<?php

class MenuModel
{
    private const WARNA = ['red', 'green', 'orange', 'purple', 'blue', 'mauve'];

    private static function ubah(array $r, int $urutan): array
    {
        return [
            'id'        => (string) $r['menu_id'],
            'nama'      => (string) $r['menu_name'],
            'kategori'  => (string) $r['category'],
            'harga'     => (int) $r['price'],
            'tersedia'  => (int) $r['status_menu'] === 1,
            'foto'      => (string) ($r['image_path'] ?? ''),
            'warna'     => self::WARNA[$urutan % count(self::WARNA)],
            'deskripsi' => (string) ($r['description'] ?? ''),
        ];
    }

    public static function semua(): array
    {
        $baris = Database::connect()
            ->query('SELECT * FROM menus ORDER BY menu_id')
            ->fetchAll();
        $hasil = [];
        foreach ($baris as $i => $r) {
            $hasil[] = self::ubah($r, $i);
        }
        return $hasil;
    }

   
    public static function perKategori(): array
    {
        $hasil = ['Makanan' => [], 'Minuman' => []];
        foreach (self::semua() as $m) {
            $hasil[$m['kategori']][] = $m;
        }
        return array_filter($hasil, fn($daftar) => !empty($daftar));
    }

    public static function cari(string $id): ?array
    {
        $st = Database::connect()->prepare('SELECT * FROM menus WHERE menu_id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $r = $st->fetch();
        return $r ? self::ubah($r, 0) : null;
    }

   
    public static function foto(array $menu): ?string
    {
        $exts   = ['jpg', 'jpeg', 'png', 'webp'];
        $folder = 'images/menu/';
        $kandidat = [];

        if ($menu['foto'] !== '') {
            $kandidat[] = $menu['foto'];
            $tanpaExt = pathinfo($menu['foto'], PATHINFO_FILENAME);
            foreach ($exts as $e) {
                $kandidat[] = $tanpaExt . '.' . $e;
            }
        }
        foreach ($exts as $e) {
            $kandidat[] = $menu['nama'] . '.' . $e;
        }

        foreach ($kandidat as $nama) {
            if (is_file(BASE_PATH . '/public/' . $folder . $nama)) {
                return $folder . $nama;
            }
        }
        return null;
    }
}