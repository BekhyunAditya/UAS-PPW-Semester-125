<?php

class RegistrationModel
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function isAlreadyRegistered($idPeserta, $idSeminar)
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

    public function countBySeminar($idSeminar)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total
             FROM registrations
             WHERE id_seminar = :id_seminar
               AND status_pendaftaran != 'Ditolak'"
        );
        $stmt->execute([':id_seminar' => (int) $idSeminar]);
        $row = $stmt->fetch();

        $total = isset($row['total']) ? $row['total'] : 0;
        return (int) $total;
    }

    public function create($idPeserta, $idSeminar, $status = 'Menunggu')
    {
        $idPeserta = (int) $idPeserta;
        $idSeminar = (int) $idSeminar;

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
            ':status_pendaftaran' => $status,
        ]);

        if (!$ok) {
            return false;
        }

        return (int) $this->db->lastInsertId();
    }

    public function getByPeserta($idPeserta)
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, s.nama_seminar, s.tanggal, s.waktu, s.lokasi, s.status AS status_seminar
             FROM registrations r
             INNER JOIN seminars s ON r.id_seminar = s.id_seminar
             WHERE r.id_peserta = :id_peserta
             ORDER BY r.tanggal_pendaftaran DESC"
        );
        $stmt->execute([':id_peserta' => (int) $idPeserta]);

        return $stmt->fetchAll();
    }

    public function getBySeminar($idSeminar, $status = '')
    {
        $sql = "SELECT r.*, u.nama AS nama_peserta, u.nim_nip, u.email, u.no_telepon, u.instansi,
                       s.nama_seminar
                FROM registrations r
                INNER JOIN users u ON r.id_peserta = u.id_user
                INNER JOIN seminars s ON r.id_seminar = s.id_seminar
                WHERE r.id_seminar = :id_seminar";
        $params = [':id_seminar' => (int) $idSeminar];

        if ($status !== '') {
            $sql .= " AND r.status_pendaftaran = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY r.tanggal_pendaftaran DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById($idPendaftaran)
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.nama AS nama_peserta, u.nim_nip, u.email, u.no_telepon, u.instansi,
                    s.nama_seminar, s.tanggal, s.waktu, s.lokasi
             FROM registrations r
             INNER JOIN users u ON r.id_peserta = u.id_user
             INNER JOIN seminars s ON r.id_seminar = s.id_seminar
             WHERE r.id_pendaftaran = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => (int) $idPendaftaran]);
        $row = $stmt->fetch();

        return $row ? $row : null;
    }

    public function updateStatus($idPendaftaran, $status)
    {
        $stmt = $this->db->prepare(
            "UPDATE registrations
             SET status_pendaftaran = :status
             WHERE id_pendaftaran = :id"
        );

        return $stmt->execute([
            ':id'     => (int) $idPendaftaran,
            ':status' => $status,
        ]);
    }
}