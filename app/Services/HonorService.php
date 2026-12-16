<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\HonorModel;
use PDO;

final class HonorService extends DomainService
{
    private readonly HonorModel $honors;

    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->honors = new HonorModel($db);
    }

    public static function calculate(int $rate, int $minutes, int $factorPercent): int
    {
        return intdiv($rate * $minutes * $factorPercent + 3000, 6000);
    }

    public function listing(array $actor, ?string $status = null): array
    {
        self::role($actor, self::FINANCE);
        return array_map(self::present(...), $this->honors->listing($status));
    }

    public function detail(array $actor, int $id): array
    {
        self::role($actor, self::FINANCE);
        $row = $this->honors->detail($id) ?? self::missing('Honor');
        return self::present($row);
    }

    public function pay(array $actor, int $id): array
    {
        self::role($actor, self::FINANCE);
        return $this->transaction(function () use ($id, $actor): array {
            $honor = $this->honors->lock($id) ?? self::missing('Honor');
            if ($honor['status'] !== 'BELUM_DICAIRKAN') {
                self::conflict('Honor sudah dicairkan.');
            }
            $this->honors->pay($id, (int) $actor['id']);
            return $this->detail($actor, $id);
        });
    }

    private static function present(array $row): array
    {
        foreach (['id', 'sesi_id', 'pengajuan_id', 'durasi_aktual_menit', 'tarif_snapshot', 'nominal_rupiah'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        $row['dicairkan_oleh_id'] = $row['dicairkan_oleh_id'] === null ? null : (int) $row['dicairkan_oleh_id'];
        $row['jadwal_mulai'] = self::jakartaTime($row['jadwal_mulai']);
        return $row;
    }
}
