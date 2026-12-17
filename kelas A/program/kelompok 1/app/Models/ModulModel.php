<?php

declare(strict_types=1);

namespace App\Models;

final class ModulModel extends Model
{
    private const MODULES = 'SELECT m.*, m.stok_fisik - m.stok_terreservasi AS stok_tersedia,
        k.nama AS mata_kuliah_nama, k.kode AS mata_kuliah_kode, k.semester_id,
        s.nomor AS semester_nomor, s.nama AS semester_nama,
        (k.aktif = 1 AND s.aktif = 1) AS kategori_aktif
        FROM modul m JOIN mata_kuliah k ON k.id=m.mata_kuliah_id JOIN semester s ON s.id=k.semester_id';

    public function listing(bool $onlyActive, ?int $owner = null, array $filters = []): array
    {
        $conditions = $onlyActive ? ['m.aktif = 1', 'k.aktif = 1', 's.aktif = 1'] : [];
        $params = [];
        if ($owner !== null) { $conditions[] = 'm.pembuat_id = ?'; $params[] = $owner; }
        foreach (['semester_id'=>'k.semester_id', 'mata_kuliah_id'=>'m.mata_kuliah_id'] as $key=>$column) {
            if (isset($filters[$key])) { $conditions[] = "$column = ?"; $params[] = $filters[$key]; }
        }
        if (!empty($filters['q'])) {
            $conditions[] = "(m.judul LIKE ? ESCAPE '!' OR m.kode LIKE ? ESCAPE '!' OR m.deskripsi LIKE ? ESCAPE '!')";
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']) . '%';
            array_push($params, $pattern, $pattern, $pattern);
        }
        return $this->rows(self::MODULES . ($conditions ? ' WHERE '.implode(' AND ',$conditions) : '')
            . ' ORDER BY s.nomor, k.nama, m.judul, m.id', $params);
    }

    public function detail(int $id): ?array
    {
        return $this->one(self::MODULES . ' WHERE m.id = ?', [$id]);
    }

    public function lock(int $id): ?array
    {
        return $this->one(self::MODULES . ' WHERE m.id = ? FOR UPDATE', [$id]);
    }

    public function lockReservation(int $application): ?array
    {
        return $this->one('SELECT * FROM reservasi_stok WHERE pengajuan_id = ? FOR UPDATE', [$application]);
    }

    public function mutations(int $id): array
    {
        return $this->rows('SELECT mutation.*, p.id AS pengajuan_id, petugas.nama AS petugas_nama
            FROM mutasi_stok mutation JOIN pengguna petugas ON petugas.id = mutation.petugas_id
            LEFT JOIN reservasi_stok r ON r.pengajuan_id = mutation.reservasi_id
            LEFT JOIN pengajuan p ON p.id = r.pengajuan_id
            WHERE mutation.modul_masuk_id = ? OR p.modul_id = ?
            ORDER BY mutation.terjadi_pada DESC, mutation.id DESC', [$id, $id]);
    }

    public function create(string $code, string $title, int $active, int $course, ?string $description, int $owner): int
    {
        $this->execute('INSERT INTO modul (kode, judul, aktif, mata_kuliah_id, deskripsi, pembuat_id, dibuat_pada)
            VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', [$code, $title, $active, $course, $description, $owner]);
        return $this->insertedId();
    }

    public function update(int $id, string $code, string $title, int $active, int $course, ?string $description): void
    {
        $this->execute('UPDATE modul SET kode = ?, judul = ?, aktif = ?, mata_kuliah_id = ?, deskripsi = ? WHERE id = ?',
            [$code, $title, $active, $course, $description, $id]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM modul WHERE id = ?', [$id]);
    }

    public function hasOpenApplications(int $id): bool
    {
        return $this->one("SELECT id FROM pengajuan WHERE modul_id = ? AND status IN ('DIAJUKAN', 'TERESERVASI') LIMIT 1", [$id]) !== null;
    }

    public function hasHistory(int $id): bool
    {
        return $this->one('SELECT id FROM pengajuan WHERE modul_id = ? LIMIT 1', [$id]) !== null
            || $this->one('SELECT id FROM mutasi_stok WHERE modul_masuk_id = ? LIMIT 1', [$id]) !== null;
    }

    public function receive(int $id, int $quantity, string $ref, int $officer): void
    {
        $this->execute("INSERT INTO mutasi_stok (modul_masuk_id, jenis, jumlah, ref_masuk, petugas_id, terjadi_pada)
            VALUES (?, 'MASUK', ?, ?, ?, UTC_TIMESTAMP())", [$id, $quantity, $ref, $officer]);
        $this->execute('UPDATE modul SET stok_fisik = stok_fisik + ? WHERE id = ?', [$quantity, $id]);
    }

    public function reserve(int $application, int $module, int $quantity, int $officer): void
    {
        $this->execute('UPDATE modul SET stok_terreservasi = stok_terreservasi + ? WHERE id = ?', [$quantity, $module]);
        $this->execute("INSERT INTO reservasi_stok (pengajuan_id, status, dibuat_pada) VALUES (?, 'AKTIF', UTC_TIMESTAMP())", [$application]);
        $this->reservationMutation($application, 'RESERVASI', $quantity, $officer);
    }

    public function finishReservation(int $application, int $module, int $quantity, int $officer, bool $handover): void
    {
        $this->execute('UPDATE modul SET stok_fisik = stok_fisik - ?, stok_terreservasi = stok_terreservasi - ?
            WHERE id = ?', [$handover ? $quantity : 0, $quantity, $module]);
        $this->execute('UPDATE reservasi_stok SET status = ?, ditutup_pada = UTC_TIMESTAMP() WHERE pengajuan_id = ?',
            [$handover ? 'DISERAHKAN' : 'DILEPAS', $application]);
        $this->reservationMutation($application, $handover ? 'SERAH' : 'LEPAS', $quantity, $officer);
    }

    private function reservationMutation(int $reservation, string $kind, int $quantity, int $officer): void
    {
        $this->execute('INSERT INTO mutasi_stok (reservasi_id, jenis, jumlah, petugas_id, terjadi_pada)
            VALUES (?, ?, ?, ?, UTC_TIMESTAMP())', [$reservation, $kind, $quantity, $officer]);
    }
}
