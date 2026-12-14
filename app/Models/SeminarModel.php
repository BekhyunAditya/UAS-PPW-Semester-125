<?php

// Model buat ngurus data seminar (tabel seminars)
class SeminarModel
{
    // Koneksi PDO ke database
    private PDO $db;

    // Constructor buat nerima koneksi database
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Ambil semua data seminar, bisa dicari berdasarkan nama/lokasi, status, atau penyelenggara
    public function getAll(string $search = '', string $status = '', ?int $organizerId = null): array
    {
        $sql = "SELECT s.*, u.nama AS nama_penyelenggara, u.email AS email_penyelenggara
                FROM seminars s
                LEFT JOIN users u ON s.id_penyelenggara = u.id_user
                WHERE 1=1";
        $params = [];

        // Filter berdasarkan penyelenggara kalo ID-nya valid
        if ($organizerId !== null && $organizerId > 0) {
            $sql .= " AND s.id_penyelenggara = :id_penyelenggara";
            $params[':id_penyelenggara'] = $organizerId;
        }

        // Cari seminar berdasarkan nama seminar atau lokasi menggunakan LIKE
        if ($search !== '') {
            $sql .= " AND (s.nama_seminar LIKE :search OR s.lokasi LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        // Filter berdasarkan status seminar kalo status diisi
        if ($status !== '') {
            $sql .= " AND s.status = :status";
            $params[':status'] = $status;
        }

        // Urutkan seminar berdasarkan tanggal paling dekat, lalu ID seminar secara menurun
        $sql .= " ORDER BY s.tanggal ASC, s.id_seminar DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Cari detail satu seminar berdasarkan ID, bisa dibatasi berdasarkan penyelenggaranya
    public function findById(int $id, ?int $organizerId = null): ?array
    {
        $sql = "SELECT s.*, u.nama AS nama_penyelenggara, u.email AS email_penyelenggara
                FROM seminars s
                LEFT JOIN users u ON s.id_penyelenggara = u.id_user
                WHERE s.id_seminar = :id";
        $params = [':id' => $id];

        // Pastikan seminar yang dicari memang milik penyelenggara tersebut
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

    // Simpen data seminar baru ke DB berdasarkan data yang dikirim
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

    // Update data seminar berdasarkan ID, termasuk nama, deskripsi, jadwal, lokasi, kuota, dan status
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

        // Batasi update ke seminar milik penyelenggara tertentu kalo ID penyelenggara diberikan
        if ($organizerId !== null && $organizerId > 0) {
            $sql .= " AND id_penyelenggara = :id_penyelenggara";
            $params[':id_penyelenggara'] = $organizerId;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    // Hapus data seminar berdasarkan ID, bisa dibatasi hanya untuk seminar milik penyelenggara tertentu
    public function delete(int $id, ?int $organizerId = null): bool
    {
        $sql = "DELETE FROM seminars WHERE id_seminar = :id";
        $params = [':id' => $id];

        // Pastikan penyelenggara hanya bisa menghapus seminar miliknya sendiri
        if ($organizerId !== null && $organizerId > 0) {
            $sql .= " AND id_penyelenggara = :id_penyelenggara";
            $params[':id_penyelenggara'] = $organizerId;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}