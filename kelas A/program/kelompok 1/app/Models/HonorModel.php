<?php

declare(strict_types=1);

namespace App\Models;

final class HonorModel extends Model
{
    private const DETAILS = 'SELECT h.*, s.mentor_id, s.pengajuan_id, s.jadwal_mulai, s.durasi_aktual_menit,
        p.topik, j.kode AS jenis_layanan, m.nama AS mentor_nama, petugas.nama AS dicairkan_oleh_nama
        FROM honor h
        JOIN sesi s ON s.id = h.sesi_id
        JOIN pengajuan p ON p.id = s.pengajuan_id
        JOIN jenis_layanan j ON j.id = p.jenis_layanan_id
        JOIN pengguna m ON m.id = s.mentor_id
        LEFT JOIN pengguna petugas ON petugas.id = h.dicairkan_oleh_id';

    public function listing(?string $status, ?int $mentor = null, ?string $from = null, ?string $to = null): array
    {
        $sql = self::DETAILS;
        $args = [];
        $where=[];
        if ($status) { $where[]='h.status = ?'; $args[]=$status; }
        if ($mentor !== null) { $where[]='s.mentor_id = ?'; $args[]=$mentor; }
        if ($from) { $where[]='s.jadwal_mulai >= ?'; $args[]=$from; }
        if ($to) { $where[]='s.jadwal_mulai < ?'; $args[]=$to; }
        if ($where) $sql.=' WHERE '.implode(' AND ',$where);
        return $this->rows($sql . ' ORDER BY h.dibuat_pada DESC, h.id DESC', $args);
    }

    public function detail(int $id): ?array
    {
        return $this->one(self::DETAILS . ' WHERE h.id = ?', [$id]);
    }

    public function lock(int $id): ?array
    {
        return $this->one('SELECT * FROM honor WHERE id = ? FOR UPDATE', [$id]);
    }

    public function create(int $session, int $tariff, string $factor, int $amount): int
    {
        $this->execute("INSERT INTO honor (sesi_id, tarif_snapshot, faktor_snapshot, nominal_rupiah, status, dibuat_pada)
            VALUES (?, ?, ?, ?, 'BELUM_DIBAYAR', UTC_TIMESTAMP())", [$session, $tariff, $factor, $amount]);
        return $this->insertedId();
    }

    public function pay(int $id, int $officer, ?string $note = null): void
    {
        $this->execute("UPDATE honor SET status = 'SUDAH_DIBAYAR', dicairkan_pada = UTC_TIMESTAMP(), dicairkan_oleh_id = ?, catatan_pembayaran = ? WHERE id = ?", [$officer, $note, $id]);
    }
}
