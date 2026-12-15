<?php

class PesananModel
{
    public const DIPESAN    = 'Dipesan';
    public const SELESAI    = 'Selesai';
    public const DIBATALKAN = 'Dibatalkan';

    private const KE_DB = [
        self::DIPESAN    => 'menunggu',
        self::SELESAI    => 'selesai',
        self::DIBATALKAN => 'batal',
    ];

    private static function idPengguna(): string
    {
        return (string) (pengguna()['user_id'] ?? '');
    }

    private static function statusTampil(string $db): string
    {
        return match ($db) {
            'selesai' => self::SELESAI,
            'batal'   => self::DIBATALKAN,
            default   => self::DIPESAN,
        };
    }

    private static function tanggal(string $ymd): string
    {
        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t = strtotime($ymd);
        return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    }

    private static function rakit(array $o): array
    {
        $st = Database::connect()->prepare(
            'SELECT m.menu_name, d.quantity, d.unit_price
               FROM order_details d JOIN menus m ON m.menu_id = d.menu_id
              WHERE d.order_id = :id ORDER BY d.orderdetail_id'
        );
        $st->execute([':id' => $o['order_id']]);
        $items = [];
        foreach ($st->fetchAll() as $d) {
            $items[] = ['nama' => $d['menu_name'], 'jumlah' => (int) $d['quantity'], 'harga' => (int) $d['unit_price']];
        }
        return [
            'kode'    => $o['order_id'],
            'tanggal' => self::tanggal((string) $o['order_date']),
            'status'  => self::statusTampil((string) $o['status_order']),
            'items'   => $items,
            'total'   => (int) $o['total_price'],
        ];
    }

    private static function daftar(string $kondisi): array
    {
        $st = Database::connect()->prepare(
            "SELECT * FROM orders WHERE user_id = :u AND $kondisi ORDER BY order_id DESC"
        );
        $st->execute([':u' => self::idPengguna()]);
        return array_map([self::class, 'rakit'], $st->fetchAll());
    }

    public static function cari(string $kode): ?array
    {
        $st = Database::connect()->prepare('SELECT * FROM orders WHERE order_id = :id AND user_id = :u LIMIT 1');
        $st->execute([':id' => $kode, ':u' => self::idPengguna()]);
        $o = $st->fetch();
        return $o ? self::rakit($o) : null;
    }

    public static function aktif(): array
    {
        return self::daftar("status_order IN ('menunggu', 'diproses')");
    }

   
    public static function riwayat(): array
    {
        return self::daftar("status_order IN ('selesai', 'batal')");
    }

   
    public static function buat(array $jumlahPerMenu): ?string
    {
        $pdo   = Database::connect();
        $items = [];
        $total = 0;

        foreach ($jumlahPerMenu as $id => $jumlah) {
            $menu   = MenuModel::cari((string) $id);
            $jumlah = max(1, min(20, (int) $jumlah));
            if ($menu === null || !$menu['tersedia']) {
                continue;
            }
        
            $st = $pdo->prepare(
                'SELECT COALESCE(SUM(mi.quantity_needed * i.cost_per_unit), 0)
                   FROM menu_ingredients mi JOIN ingredients i ON i.ingredient_id = mi.ingredient_id
                  WHERE mi.menu_id = :m'
            );
            $st->execute([':m' => $menu['id']]);
            $items[] = [
                'menu_id' => $menu['id'],
                'jumlah'  => $jumlah,
                'harga'   => $menu['harga'],
                'modal'   => (int) round((float) $st->fetchColumn()),
            ];
            $total += $menu['harga'] * $jumlah;
        }
        if (empty($items)) {
            return null;
        }

        $pdo->beginTransaction();
        try {
           
            $terakhir = $pdo->query('SELECT order_id FROM orders ORDER BY LENGTH(order_id) DESC, order_id DESC LIMIT 1')->fetchColumn();
            $angka    = $terakhir ? (int) substr((string) $terakhir, 3) : 0;
            $kode     = 'SP-' . str_pad((string) ($angka + 1), 4, '0', STR_PAD_LEFT);

            $pdo->prepare(
                "INSERT INTO orders (order_id, user_id, order_date, total_price, status_order)
                 VALUES (:id, :u, :tgl, :total, 'menunggu')"
            )->execute([':id' => $kode, ':u' => self::idPengguna(), ':tgl' => date('Y-m-d'), ':total' => $total]);

            $ins = $pdo->prepare(
                'INSERT INTO order_details (orderdetail_id, order_id, menu_id, quantity, unit_price, unit_ingredient_cost)
                 VALUES (:did, :oid, :mid, :qty, :harga, :modal)'
            );
            foreach ($items as $n => $it) {
                $ins->execute([
                    ':did'   => $kode . '-' . ($n + 1),
                    ':oid'   => $kode,
                    ':mid'   => $it['menu_id'],
                    ':qty'   => $it['jumlah'],
                    ':harga' => $it['harga'],
                    ':modal' => $it['modal'],
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            return null;
        }
        return $kode;
    }

   
    public static function ubahStatus(string $kode, string $statusBaru): bool
    {
        if (!isset(self::KE_DB[$statusBaru])) {
            return false;
        }
        $st = Database::connect()->prepare(
            "UPDATE orders SET status_order = :baru
              WHERE order_id = :id AND user_id = :u AND status_order IN ('menunggu', 'diproses')"
        );
        $st->execute([':baru' => self::KE_DB[$statusBaru], ':id' => $kode, ':u' => self::idPengguna()]);
        return $st->rowCount() > 0;
    }
}