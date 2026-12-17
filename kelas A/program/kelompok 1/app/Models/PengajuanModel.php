<?php

declare(strict_types=1);

namespace App\Models;

final class PengajuanModel extends Model
{
    private const SUMMARY = 'SELECT p.*, j.kode AS jenis_layanan, j.nama AS jenis_nama,
        student.nama AS mahasiswa_nama, s.id AS sesi_id, s.status AS status_sesi, s.mentor_id,
        mentor.nama AS mentor_nama, s.jadwal_mulai, s.durasi_rencana_menit, s.durasi_aktual_menit,
        s.catatan_sesi, s.dicatat_pada, s.ditutup_pada, m.kode AS modul_kode, m.judul AS modul_judul,
        r.status AS status_reservasi
        FROM pengajuan p
        JOIN jenis_layanan j ON j.id = p.jenis_layanan_id
        JOIN pengguna student ON student.id = p.mahasiswa_id
        LEFT JOIN sesi s ON s.pengajuan_id = p.id
        LEFT JOIN pengguna mentor ON mentor.id = s.mentor_id
        LEFT JOIN modul m ON m.id = p.modul_id
        LEFT JOIN reservasi_stok r ON r.pengajuan_id = p.id';

    public function detail(int $id): ?array
    {
        return $this->one(self::SUMMARY . ' WHERE p.id = ?', [$id]);
    }

    public function listing(?int $student, ?int $mentor, ?string $status, ?string $search): array
    {
        $where = [];
        $args = [];
        if ($student !== null) {
            $where[] = 'p.mahasiswa_id = ?';
            $args[] = $student;
        }
        if ($mentor !== null) {
            $where[] = 's.mentor_id = ?';
            $args[] = $mentor;
        }
        if ($status !== null && $status !== '') {
            $where[] = 'p.status = ?';
            $args[] = $status;
        }
        if ($search !== null && trim($search) !== '') {
            $where[] = '(LOCATE(?, p.topik) > 0 OR LOCATE(?, student.nama) > 0 OR CAST(p.id AS CHAR) = ?)';
            $term = trim($search);
            array_push($args, $term, $term, ltrim($term, '#'));
        }
        $sql = self::SUMMARY . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        return $this->rows($sql . ' ORDER BY p.dibuat_pada DESC, p.id DESC', $args);
    }

    public function lock(int $id): ?array
    {
        return $this->one('SELECT * FROM pengajuan WHERE id = ? FOR UPDATE', [$id]);
    }

    public function type(string $code): ?array
    {
        return $this->one('SELECT id, kode FROM jenis_layanan WHERE kode = ?', [$code]);
    }

    public function typeById(int $id, bool $current = false): ?array
    {
        return $this->one('SELECT id, kode, tarif_per_jam FROM jenis_layanan WHERE id = ?'
            . ($current ? ' LOCK IN SHARE MODE' : ''), [$id]);
    }

    public function create(int $student, int $type, ?int $module, ?int $quantity, string $topic, ?string $notes): int
    {
        $this->execute("INSERT INTO pengajuan (mahasiswa_id, jenis_layanan_id, modul_id, jumlah_modul,
            topik, catatan, status, dibuat_pada, diperbarui_pada)
            VALUES (?, ?, ?, ?, ?, ?, 'DIAJUKAN', UTC_TIMESTAMP(), UTC_TIMESTAMP())",
            [$student, $type, $module, $quantity, $topic, $notes]);
        return $this->insertedId();
    }

    public function setStatus(int $id, string $status): void
    {
        $this->execute('UPDATE pengajuan SET status = ?, diperbarui_pada = UTC_TIMESTAMP() WHERE id = ?', [$status, $id]);
    }

    public function history(int $id): array
    {
        return $this->rows('SELECT r.*, u.nama AS aktor_nama FROM riwayat_layanan r
            JOIN pengguna u ON u.id = r.aktor_id
            WHERE r.pengajuan_id = ? ORDER BY r.terjadi_pada, r.id', [$id]);
    }

    public function event(int $id, int $actor, string $action, ?string $previous, string $next,
        ?string $previousSession = null, ?string $nextSession = null, ?string $reason = null): void
    {
        $this->execute('INSERT INTO riwayat_layanan (pengajuan_id, aktor_id, aksi,
            status_pengajuan_awal, status_pengajuan_akhir, status_sesi_awal, status_sesi_akhir, alasan, terjadi_pada)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
            [$id, $actor, $action, $previous, $next, $previousSession, $nextSession, $reason]);
    }
}
