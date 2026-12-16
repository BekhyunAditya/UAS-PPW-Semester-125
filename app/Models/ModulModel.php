<?php

declare(strict_types=1);

namespace App\Models;

final class ModulModel extends Model
{
    private const MODULES = 'SELECT m.*, m.stok_fisik - m.stok_terreservasi AS stok_tersedia FROM modul m';

    public function listing(bool $onlyActive): array
    {
        $condition = $onlyActive ? ' WHERE m.aktif = 1' : '';
        return $this->rows(self::MODULES . $condition . ' ORDER BY m.judul, m.id');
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

    public function create(string $code, string $title, int $active): int
    {
        $this->execute('INSERT INTO modul (kode, judul, aktif) VALUES (?, ?, ?)', [$code, $title, $active]);
        return $this->insertedId();
    }

    public function update(int $id, string $code, string $title, int $active): void
    {
        $this->execute('UPDATE modul SET kode = ?, judul = ?, aktif = ? WHERE id = ?', [$code, $title, $active, $id]);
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
