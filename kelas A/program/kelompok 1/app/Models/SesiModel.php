<?php

declare(strict_types=1);

namespace App\Models;

final class SesiModel extends Model
{
    private const DETAILS = 'SELECT s.*, p.mahasiswa_id, p.topik, p.status AS status_pengajuan,
        j.kode AS jenis_layanan, j.nama AS jenis_nama, student.nama AS mahasiswa_nama, mentor.nama AS mentor_nama
        FROM sesi s
        JOIN pengajuan p ON p.id = s.pengajuan_id
        JOIN jenis_layanan j ON j.id = p.jenis_layanan_id
        JOIN pengguna student ON student.id = p.mahasiswa_id
        JOIN pengguna mentor ON mentor.id = s.mentor_id';

    public function detail(int $id): ?array
    {
        return $this->one(self::DETAILS . ' WHERE s.id = ?', [$id]);
    }

    public function listing(?int $student, ?int $mentor): array
    {
        $sql = self::DETAILS;
        $args = [];
        if ($student !== null) {
            $sql .= ' WHERE p.mahasiswa_id = ?';
            $args[] = $student;
        } elseif ($mentor !== null) {
            $sql .= ' WHERE s.mentor_id = ?';
            $args[] = $mentor;
        }
        return $this->rows($sql . " ORDER BY CASE s.status WHEN 'TERJADWAL' THEN 1
            WHEN 'TERLAKSANA' THEN 2 ELSE 3 END, s.jadwal_mulai, s.id", $args);
    }

    public function submissionId(int $id): ?int
    {
        $row = $this->one('SELECT pengajuan_id FROM sesi WHERE id = ?', [$id]);
        return $row === null ? null : (int) $row['pengajuan_id'];
    }

    public function lock(int $id): ?array
    {
        return $this->one('SELECT * FROM sesi WHERE id = ? FOR UPDATE', [$id]);
    }

    public function lockBySubmission(int $id): ?array
    {
        return $this->one('SELECT * FROM sesi WHERE pengajuan_id = ? FOR UPDATE', [$id]);
    }

    public function mentors(): array
    {
        return $this->rows("SELECT u.id, u.nama FROM pengguna u JOIN peran p ON p.id = u.peran_id
            WHERE p.kode = 'DOSEN' AND u.aktif = 1 ORDER BY u.nama, u.id");
    }

    public function lockMentor(int $id): ?array
    {
        // Lock the account row directly so the lookup cannot acquire a lock on the role master.
        $mentor = $this->one('SELECT id, peran_id, aktif FROM pengguna WHERE id = ? FOR UPDATE', [$id]);
        if ($mentor === null) {
            return null;
        }
        $role = $this->one('SELECT kode FROM peran WHERE id = ?', [$mentor['peran_id']]);
        $mentor['peran'] = $role['kode'] ?? null;
        return $mentor;
    }

    public function overlaps(int $mentor, string $start, string $end): bool
    {
        // Two half-open intervals intersect exactly when each starts before the other ends.
        // The locking read inspects the committed schedule after the mentor lock is acquired.
        return $this->one("SELECT id FROM sesi WHERE mentor_id = ? AND status IN ('TERJADWAL', 'TERLAKSANA')
            AND jadwal_mulai < ? AND DATE_ADD(jadwal_mulai, INTERVAL durasi_rencana_menit MINUTE) > ?
            LIMIT 1 FOR UPDATE", [$mentor, $end, $start]) !== null;
    }

    public function schedule(int $application, int $mentor, string $start, int $minutes): int
    {
        $this->execute("INSERT INTO sesi (pengajuan_id, mentor_id, jadwal_mulai, durasi_rencana_menit, status)
            VALUES (?, ?, ?, ?, 'TERJADWAL')", [$application, $mentor, $start, $minutes]);
        return $this->insertedId();
    }

    public function cancel(int $id): void
    {
        $this->execute("UPDATE sesi SET status = 'DIBATALKAN' WHERE id = ?", [$id]);
    }

    public function record(int $id, int $minutes, string $notes): void
    {
        $this->execute("UPDATE sesi SET status = 'TERLAKSANA', durasi_aktual_menit = ?,
            catatan_sesi = ?, dicatat_pada = UTC_TIMESTAMP() WHERE id = ?", [$minutes, $notes, $id]);
    }

    public function close(int $id): void
    {
        $this->execute("UPDATE sesi SET status = 'SELESAI', ditutup_pada = UTC_TIMESTAMP() WHERE id = ?", [$id]);
    }
}
