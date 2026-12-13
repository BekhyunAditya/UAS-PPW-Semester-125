
<?php

class Kategori {
    private PDO $db;

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    // Mengambil semua data kategori
    public function all(): array {
        $sql = 'SELECT * FROM kategori
                ORDER BY ID_KATEGORI ASC';

        return $this->db->query($sql)->fetchAll();
    }

    // Mengambil kategori berdasarkan ID
    public function find(int $id): array|false {
        $sql = 'SELECT * FROM kategori
                WHERE ID_KATEGORI = :id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }
}
