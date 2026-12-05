<?php

class SeminarModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(string $search = '', string $status = ''): array
    {
        $sql = "SELECT * FROM seminars WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (nama_seminar LIKE :search OR lokasi LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($status !== '') {
            $sql .= " AND status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY tanggal ASC, id_seminar DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM seminars WHERE id_seminar = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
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

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE seminars SET
                nama_seminar = :nama_seminar,
                deskripsi = :deskripsi,
                tanggal = :tanggal,
                waktu = :waktu,
                lokasi = :lokasi,
                kuota = :kuota,
                status = :status
            WHERE id_seminar = :id"
        );

        return $stmt->execute([
            ':id' => $id,
            ':nama_seminar' => $data['nama_seminar'],
            ':deskripsi' => $data['deskripsi'],
            ':tanggal' => $data['tanggal'],
            ':waktu' => $data['waktu'],
            ':lokasi' => $data['lokasi'],
            ':kuota' => $data['kuota'],
            ':status' => $data['status'],
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM seminars WHERE id_seminar = :id");
        return $stmt->execute([':id' => $id]);
    }
}