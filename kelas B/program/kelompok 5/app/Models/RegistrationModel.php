<?php

// Model buat ngurus data pendaftaran seminar (tabel registrations)
class RegistrationModel
{
    // Koneksi PDO ke database
    private PDO $db;

    // Constructor buat nerima koneksi database
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Rapihin variasi penulisan status biar seragam sesuai nilai di DB
    private function normalizeStatus(string $status): string
    {
        $clean = trim($status);
        if (strcasecmp($clean, 'Menunggu Verifikasi') === 0 || $clean === '') {
            return 'Menunggu';
        }
        if (strcasecmp($clean, 'Terverifikasi') === 0) {
            return 'Terverifikasi';
        }
        if (strcasecmp($clean, 'Ditolak') === 0) {
            return 'Ditolak';
        }

        return $clean;
    }

    // Cek apakah peserta ini udah pernah daftar di seminar yang sama
    public function isAlreadyRegistered($idPeserta, $idSeminar): bool
    {
        $stmt = $this->db->prepare(
            "SELECT id_pendaftaran
             FROM registrations
             WHERE id_peserta = :id_peserta AND id_seminar = :id_seminar
             LIMIT 1"
        );
        $stmt->execute([
            ':id_peserta' => (int) $idPeserta,
            ':id_seminar' => (int) $idSeminar,
        ]);

        return (bool) $stmt->fetch();
    }

    // Itung jumlah pendaftar aktif di seminar; status 'Ditolak' ga diitung biar kuota ga kepake
    public function countBySeminar($idSeminar): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total
             FROM registrations
             WHERE id_seminar = :id_seminar
               AND status_pendaftaran != 'Ditolak'"
        );
        $stmt->execute([':id_seminar' => (int) $idSeminar]);
        $row = $stmt->fetch();

        return isset($row['total']) ? (int) $row['total'] : 0;
    }

    // Simpen pendaftaran baru ke DB; balikin ID pendaftaran atau false kalo gagal
    public function create($idPeserta, $idSeminar, $status = 'Menunggu')
    {
        $idPeserta = (int) $idPeserta;
        $idSeminar = (int) $idSeminar;
        $statusNorm = $this->normalizeStatus((string) $status);

        // Tolak kalo ID peserta atau seminar ga valid
        if ($idPeserta <= 0 || $idSeminar <= 0) {
            return false;
        }

        // Cegah daftar dobel di seminar yang sama
        if ($this->isAlreadyRegistered($idPeserta, $idSeminar)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO registrations (
                id_peserta, id_seminar, tanggal_pendaftaran, status_pendaftaran
            ) VALUES (
                :id_peserta, :id_seminar, NOW(), :status_pendaftaran
            )"
        );

        $ok = $stmt->execute([
            ':id_peserta'         => $idPeserta,
            ':id_seminar'         => $idSeminar,
            ':status_pendaftaran' => $statusNorm,
        ]);

        if (!$ok) {
            return false;
        }

        return (int) $this->db->lastInsertId();
    }

    // Ambil semua riwayat pendaftaran milik satu peserta beserta info seminarnya
    public function getByPeserta($idPeserta): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, s.nama_seminar, s.tanggal, s.waktu, s.lokasi, s.status AS status_seminar
             FROM registrations r
             INNER JOIN seminars s ON r.id_seminar = s.id_seminar
             WHERE r.id_peserta = :id_peserta
             ORDER BY r.tanggal_pendaftaran DESC, r.id_pendaftaran DESC"
        );
        $stmt->execute([':id_peserta' => (int) $idPeserta]);

        return $stmt->fetchAll();
    }

    // Ambil daftar peserta pada satu seminar, bisa difilter berdasarkan status
    public function getBySeminar($idSeminar, $status = ''): array
    {
        $sql = "SELECT r.*,
                       u.nama AS nama_peserta, u.nim_nip, u.email, u.no_telepon, u.instansi,
                       s.nama_seminar, s.tanggal, s.waktu, s.lokasi
                FROM registrations r
                INNER JOIN users u ON r.id_peserta = u.id_user
                INNER JOIN seminars s ON r.id_seminar = s.id_seminar
                WHERE r.id_seminar = :id_seminar";
        $params = [':id_seminar' => (int) $idSeminar];

        // Filter status cuma dipasang kalo diisi dan bukan 'semua'
        if (trim((string) $status) !== '' && strtolower(trim((string) $status)) !== 'semua') {
            $sql .= " AND r.status_pendaftaran = :status";
            $params[':status'] = $this->normalizeStatus((string) $status);
        }

        $sql .= " ORDER BY r.tanggal_pendaftaran DESC, r.id_pendaftaran DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Ambil semua pendaftaran di seminar milik penyelenggara tertentu (opsional filter seminar & status)
    public function getByPenyelenggara($idPenyelenggara, $idSeminar = 0, $status = ''): array
    {
        $sql = "SELECT r.*,
                       u.nama AS nama_peserta, u.nim_nip, u.email, u.no_telepon, u.instansi,
                       s.nama_seminar, s.tanggal, s.waktu, s.lokasi, s.id_penyelenggara
                FROM registrations r
                INNER JOIN users u ON r.id_peserta = u.id_user
                INNER JOIN seminars s ON r.id_seminar = s.id_seminar
                WHERE s.id_penyelenggara = :id_penyelenggara";
        $params = [':id_penyelenggara' => (int) $idPenyelenggara];

        // Filter per seminar kalo id_seminar valid (> 0)
        if ((int) $idSeminar > 0) {
            $sql .= " AND r.id_seminar = :id_seminar";
            $params[':id_seminar'] = (int) $idSeminar;
        }

        // Filter status cuma dipasang kalo diisi dan bukan 'semua'
        if (trim((string) $status) !== '' && strtolower(trim((string) $status)) !== 'semua') {
            $sql .= " AND r.status_pendaftaran = :status";
            $params[':status'] = $this->normalizeStatus((string) $status);
        }

        $sql .= " ORDER BY r.tanggal_pendaftaran DESC, r.id_pendaftaran DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Ambil seluruh data pendaftaran lintas seminar & user (opsional filter status)
    public function getAll($status = ''): array
    {
        $sql = "SELECT r.*,
                       u.nama AS nama_peserta, u.nim_nip, u.email, u.no_telepon, u.instansi,
                       s.nama_seminar, s.tanggal, s.waktu, s.lokasi
                FROM registrations r
                INNER JOIN users u ON r.id_peserta = u.id_user
                INNER JOIN seminars s ON r.id_seminar = s.id_seminar
                WHERE 1=1";
        $params = [];

        // Filter status cuma dipasang kalo diisi dan bukan 'semua'
        if (trim((string) $status) !== '' && strtolower(trim((string) $status)) !== 'semua') {
            $sql .= " AND r.status_pendaftaran = :status";
            $params[':status'] = $this->normalizeStatus((string) $status);
        }

        $sql .= " ORDER BY r.tanggal_pendaftaran DESC, r.id_pendaftaran DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Cari detail satu data pendaftaran berdasarkan ID; balikin null kalo ga ketemu
    public function findById($idPendaftaran): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*,
                    u.nama AS nama_peserta, u.nim_nip, u.email, u.no_telepon, u.instansi,
                    s.nama_seminar, s.tanggal, s.waktu, s.lokasi
             FROM registrations r
             INNER JOIN users u ON r.id_peserta = u.id_user
             INNER JOIN seminars s ON r.id_seminar = s.id_seminar
             WHERE r.id_pendaftaran = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => (int) $idPendaftaran]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    // Ubah status pendaftaran (Menunggu / Terverifikasi / Ditolak) buat acc atau tolak peserta
    public function updateStatus($idPendaftaran, $status): bool
    {
        $idPendaftaran = (int) $idPendaftaran;
        $statusNorm = $this->normalizeStatus((string) $status);
        $allowed = ['Menunggu', 'Terverifikasi', 'Ditolak'];

        // Pastiin ID valid dan status udah masuk daftar yang diizinkan
        if ($idPendaftaran <= 0 || !in_array($statusNorm, $allowed, true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE registrations
             SET status_pendaftaran = :status
             WHERE id_pendaftaran = :id"
        );

        return $stmt->execute([
            ':id'     => $idPendaftaran,
            ':status' => $statusNorm,
        ]);
    }
}