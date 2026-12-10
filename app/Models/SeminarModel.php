<?php

class SeminarModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(string $search = '', string $status = '', ?int $organizerId = null): array
    {
        $sql = "SELECT s.*, u.nama AS nama_penyelenggara, u.email AS email_penyelenggara
                FROM seminars s
                LEFT JOIN users u ON s.id_penyelenggara = u.id_user
                WHERE 1=1";
        $params = [];

        if ($organizerId !== null && $organizerId > 0) {
            $sql .= " AND s.id_penyelenggara = :id_penyelenggara";
            $params[':id_penyelenggara'] = $organizerId;
        }

        if ($search !== '') {
            $sql .= " AND (s.nama_seminar LIKE :search OR s.lokasi LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($status !== '') {
            $sql .= " AND s.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY s.tanggal ASC, s.id_seminar DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById(int $id, ?int $organizerId = null): ?array
    {
        $sql = "SELECT s.*, u.nama AS nama_penyelenggara, u.email AS email_penyelenggara
                FROM seminars s
                LEFT JOIN users u ON s.id_penyelenggara = u.id_user
                WHERE s.id_seminar = :id";
        $params = [':id' => $id];

        if ($organizerId !== null && $organizerId > 0) {
            $sql .= " AND s.id_penyelenggara = :id_penyelenggara";
            $params[':id_penyelenggara'] = $organizerId;
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $seminar = $stmt->fetch();

        return $seminar ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO seminars (
                id_penyelenggara, nama_seminar, deskripsi, tanggal, waktu, lokasi, kuota, status
            ) VALUES (
                :id_penyelenggara, :nama_seminar, :deskripsi, :tanggal, :waktu, :lokasi, :kuota, :status
            )"
        );

        return $stmt->execute([
            ':id_penyelenggara' => $data['id_penyelenggara'],
            ':nama_seminar' => $data['nama_seminar'],
            ':deskripsi' => $data['deskripsi'],
            ':tanggal' => $data['tanggal'],
            ':waktu' => $data['waktu'],
            ':lokasi' => $data['lokasi'],
            ':kuota' => $data['kuota'],
            ':status' => $data['status'] ?? 'Aktif',
        ]);
    }

    public function update(int $id, array $data, ?int $organizerId = null): bool
    {
        $sql = "UPDATE seminars SET
                nama_seminar = :nama_seminar,
                deskripsi = :deskripsi,
                tanggal = :tanggal,
                waktu = :waktu,
                lokasi = :lokasi,
                kuota = :kuota,
                status = :status
            WHERE id_seminar = :id";

        $params = [
            ':id' => $id,
            ':nama_seminar' => $data['nama_seminar'],
            ':deskripsi' => $data['deskripsi'],
            ':tanggal' => $data['tanggal'],
            ':waktu' => $data['waktu'],
            ':lokasi' => $data['lokasi'],
            ':kuota' => $data['kuota'],
            ':status' => $data['status'],
        ];

        if ($organizerId !== null && $organizerId > 0) {
            $sql .= " AND id_penyelenggara = :id_penyelenggara";
            $params[':id_penyelenggara'] = $organizerId;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id, ?int $organizerId = null): bool
    {
        $sql = "DELETE FROM seminars WHERE id_seminar = :id";
        $params = [':id' => $id];

        if ($organizerId !== null && $organizerId > 0) {
            $sql .= " AND id_penyelenggara = :id_penyelenggara";
            $params[':id_penyelenggara'] = $organizerId;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}